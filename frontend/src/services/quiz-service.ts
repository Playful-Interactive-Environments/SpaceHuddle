import {
  apiExecuteDelete,
  apiExecuteGetHandled,
  apiExecutePost,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import { Hierarchy } from '@/types/api/Hierarchy';
import { Idea } from '@/types/api/Idea';
import { Vote, VoteResult, VoteResultDetail } from '@/types/api/Vote';
import { Avatar } from '@/types/api/Participant';

/* eslint-disable @typescript-eslint/no-explicit-any*/

/*
 * Questions, answers and participant answers of the quiz family (quiz, survey, talk, brainhex,
 * personalityTest) – API v2.
 *
 * In v1 questions were ideas, answer options child ideas (hierarchy), chosen answers votes on the answer
 * options and free answers child ideas of the participants. In v2 they are stored in question, answer,
 * choice_question and choice_answer.
 * This service offers the functions and data shapes of hierarchy-service / voting-service that the quiz
 * modules use, so the modules only have to call this service instead.
 */

// pure helpers on Hierarchy objects can still be used
export {
  convertToQuestions,
  getHierarchyResult,
  getParentResult,
} from '@/services/hierarchy-service';

export const ROOT_PARENT = '{parentHierarchyId}';
export const ALL_CHILDREN = 'all';

/** modules whose content is stored as question / answer / choice (in v1 as ideas) */
export const QUIZ_MODULES = [
  'quiz',
  'survey',
  'talk',
  'brainhex',
  'personalityTest',
];

/** true if the task contains a module of the quiz family */
export const isQuizTask = (task: any): boolean =>
  !!task &&
  Array.isArray(task.modules) &&
  task.modules.some((module: any) => QUIZ_MODULES.includes(module?.name));

type ItemKind = 'question' | 'answer' | 'choice';
/** kind of the ids that were read (hierarchy objects can be questions, answers or free answers) */
const itemKind: { [id: string]: ItemKind } = {};
/** question of an answer option */
const answerQuestion: { [answerId: string]: string } = {};

/* ------------------------------------------------------------------------ */
/* conversion                                                                */
/* ------------------------------------------------------------------------ */

const media = async (
  mediaId: string | null,
  authHeaderType: EndpointAuthorisationType
): Promise<any> => {
  if (!mediaId) return null;
  try {
    return await apiExecuteGetHandled<any>(
      `/${EndpointType.MEDIA}/${mediaId}/`,
      null,
      authHeaderType
    );
  } catch {
    return null;
  }
};

export const convertQuestionToHierarchy = (question: any): Hierarchy => {
  itemKind[question.id] = 'question';
  for (const answer of question.answers ?? []) {
    itemKind[answer.id] = 'answer';
    answerQuestion[answer.id] = question.id;
  }
  const parameter = { ...(question.parameter ?? {}) };
  parameter.questionType = question.answerType;
  parameter.hasAnswer = question.hasCorrectAnswer;
  if (question.correctAnswer !== null && question.correctAnswer !== undefined)
    parameter.correctValue = isNaN(Number(question.correctAnswer))
      ? question.correctAnswer
      : Number(question.correctAnswer);
  if (question.minValue !== null) parameter.minValue = question.minValue;
  if (question.maxValue !== null) parameter.maxValue = question.maxValue;
  if (question.explanation) parameter.explanation = question.explanation;
  if (question.dependenceQuestionId)
    parameter.dependency = question.dependenceQuestionId;
  if (
    question.dependenceAnswer !== null &&
    question.dependenceAnswer !== undefined
  )
    parameter.dependenceValue = question.dependenceAnswer;
  if (question.points !== null && question.points !== undefined)
    parameter.points = question.points;
  return {
    id: question.id,
    parentId: null,
    timestamp: question.timestamp ?? null,
    description: question.description,
    keywords: question.title,
    parameter: parameter,
    imageTimestamp: null,
    image: null,
    link: null,
    order: question.order ?? 0,
    isOwn: false,
    childCount: question.childCount ?? (question.answers ?? []).length,
    avatar: null,
    mediaId: question.mediaId,
  } as Hierarchy;
};

export const convertAnswerToHierarchy = (
  answer: any,
  questionId: string
): Hierarchy => {
  itemKind[answer.id] = 'answer';
  answerQuestion[answer.id] = questionId;
  return {
    id: answer.id,
    parentId: questionId,
    timestamp: answer.timestamp ?? null,
    description: answer.parameter?.v1Description ?? null,
    keywords: answer.title,
    parameter: { ...(answer.parameter ?? {}), isCorrect: answer.isCorrect },
    imageTimestamp: null,
    image: null,
    link: null,
    order: answer.order ?? 0,
    isOwn: false,
    childCount: 0,
    avatar: null,
    mediaId: answer.mediaId,
  } as Hierarchy;
};

/** a free answer (choice with value) in the shape of a child hierarchy of the question */
export const convertChoiceToHierarchy = (choice: any): Hierarchy => {
  itemKind[choice.id] = 'choice';
  return {
    id: choice.id,
    parentId: choice.questionId,
    timestamp: choice.timestamp ?? null,
    description: null,
    keywords: choice.value ?? '',
    parameter: {},
    imageTimestamp: null,
    image: null,
    link: null,
    order: 0,
    isOwn: true,
    childCount: 0,
    avatar: choice.avatar ?? null,
  } as Hierarchy;
};

const addMedia = async (
  items: Hierarchy[],
  authHeaderType: EndpointAuthorisationType
): Promise<Hierarchy[]> => {
  await Promise.all(
    items
      .filter((item: any) => item.mediaId)
      .map(async (item: any) => {
        const data = await media(item.mediaId, authHeaderType);
        if (data) {
          item.image = data.data ?? null;
          item.link = data.url ?? null;
          item.imageTimestamp = data.timestamp ?? null;
        }
      })
  );
  return items;
};

/** chosen answers of choices in the vote shape (ideaId = answer option) */
export const convertChoicesToVotes = (choices: any[]): Vote[] => {
  const votes: Vote[] = [];
  for (const choice of choices ?? []) {
    for (const answer of choice.answers ?? []) {
      answerQuestion[answer.id] = choice.questionId;
      votes.push({
        id: `${choice.id}|${answer.id}`,
        ideaId: answer.id,
        rating: answer.rating ?? 1,
        detailRating: answer.detailRating ?? answer.rating ?? 1,
        parameter: {},
        timestamp: choice.timestamp,
        avatar: choice.avatar,
        participantId: choice.participantId,
        choiceId: choice.id,
      } as Vote);
    }
  }
  return votes;
};

/* ------------------------------------------------------------------------ */
/* questions / answers in the hierarchy shape                                */
/* ------------------------------------------------------------------------ */

const questionsUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.QUESTIONS}/`;
const answersUrl = (questionId: string): string =>
  `/${EndpointType.QUESTION}/${questionId}/${EndpointType.ANSWERS}/`;
const choicesUrl = (questionId: string): string =>
  `/${EndpointType.QUESTION}/${questionId}/${EndpointType.CHOICES}/`;
const taskChoicesUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.CHOICES}/`;

const listUrl = (taskId: string, parentId: string | null): string => {
  if (!parentId || parentId === ROOT_PARENT) return questionsUrl(taskId);
  if (parentId === ALL_CHILDREN) return `all::${questionsUrl(taskId)}`;
  return answersUrl(parentId);
};

const getChildren = async (
  questionId: string,
  answers: any[],
  authHeaderType: EndpointAuthorisationType
): Promise<Hierarchy[]> => {
  const children = (answers ?? []).map((answer) =>
    convertAnswerToHierarchy(answer, questionId)
  );
  const choices = await apiExecuteGetHandled<any[]>(
    choicesUrl(questionId),
    [],
    authHeaderType
  );
  for (const choice of choices ?? []) {
    if (choice.value !== null && choice.value !== undefined)
      children.push(convertChoiceToHierarchy(choice));
  }
  return await addMedia(children, authHeaderType);
};

/**
 * Questions (parentId null / ROOT_PARENT), all answers of the task (ALL_CHILDREN) or the answers of a
 * question incl. the free answers of the participants.
 */
export const registerGetList = (
  taskId: string,
  parentHierarchyId: string | null,
  callback: (result: any, parentID: string | null) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Hierarchy[]> => {
  if (!parentHierarchyId || parentHierarchyId === ROOT_PARENT) {
    return cashService.registerSimplifiedGet<Hierarchy[]>(
      questionsUrl(taskId),
      callback,
      [],
      authHeaderType,
      maxDelaySeconds,
      async (questions: any[]) =>
        addMedia(
          (questions ?? []).map(convertQuestionToHierarchy),
          authHeaderType
        ),
      [parentHierarchyId]
    );
  }
  if (parentHierarchyId === ALL_CHILDREN) {
    return cashService.registerSimplifiedGet<Hierarchy[]>(
      questionsUrl(taskId),
      callback,
      [],
      authHeaderType,
      maxDelaySeconds,
      async (questions: any[]) => {
        const result: Hierarchy[] = [];
        for (const question of questions ?? []) {
          itemKind[question.id] = 'question';
          result.push(
            ...(await getChildren(
              question.id,
              question.answers,
              authHeaderType
            ))
          );
        }
        return result;
      },
      [parentHierarchyId],
      'all::'
    );
  }
  return cashService.registerSimplifiedGet<Hierarchy[]>(
    answersUrl(parentHierarchyId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (answers: any[]) =>
      getChildren(parentHierarchyId, answers, authHeaderType),
    [parentHierarchyId]
  );
};

export const deregisterGetList = (
  taskId: string,
  parentHierarchyId: string | null,
  callback: (result: any, parentID: string | null) => void
): void => {
  cashService.deregisterGet(listUrl(taskId, parentHierarchyId), callback);
};

export const refreshCash = (
  taskId: string,
  parentHierarchyId: string | null
): void => {
  cashService.refreshCash(listUrl(taskId, parentHierarchyId));
};

export const registerGetQuestions = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Hierarchy[]> => {
  return registerGetList(
    taskId,
    ROOT_PARENT,
    callback,
    authHeaderType,
    maxDelaySeconds
  );
};

export const deregisterGetQuestions = (
  taskId: string,
  callback: (result: any) => void
): void => {
  deregisterGetList(taskId, ROOT_PARENT, callback);
};

/** questions and answer options of the task in the idea shape (statistics) */
export const registerGetIdeasForTask = (
  taskId: string,
  orderType: string | null = null,
  refId: string | null = null,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Idea[]> => {
  return cashService.registerSimplifiedGet<Idea[]>(
    questionsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (questions: any[]) => {
      const ideas: any[] = [];
      for (const question of questions ?? []) {
        ideas.push(convertQuestionToHierarchy(question));
        for (const answer of question.answers ?? [])
          ideas.push(convertAnswerToHierarchy(answer, question.id));
      }
      return ideas.map((item) => {
        return { ...item, state: 'NEW', avatar: [], count: 1 } as Idea;
      });
    },
    null,
    'ideas::'
  );
};

const questionRequest = (data: Partial<Hierarchy>): any => {
  const parameter = { ...(data.parameter ?? {}) };
  const request: any = {};
  if (data.keywords !== undefined) request.title = data.keywords;
  if (data.description !== undefined) request.description = data.description;
  if (data.order !== undefined) request.order = data.order;
  if (data.parameter !== undefined) {
    if ('questionType' in parameter)
      request.answerType = parameter.questionType;
    if ('hasAnswer' in parameter)
      request.hasCorrectAnswer = !!parameter.hasAnswer;
    if ('correctValue' in parameter)
      request.correctAnswer =
        parameter.correctValue === null || parameter.correctValue === undefined
          ? null
          : `${parameter.correctValue}`;
    if ('minValue' in parameter) request.minValue = parameter.minValue;
    if ('maxValue' in parameter) request.maxValue = parameter.maxValue;
    if ('explanation' in parameter) request.explanation = parameter.explanation;
    if ('dependency' in parameter)
      request.dependenceQuestionId = parameter.dependency || null;
    if ('dependenceValue' in parameter)
      request.dependenceAnswer =
        parameter.dependenceValue === null ||
        parameter.dependenceValue === undefined
          ? null
          : `${parameter.dependenceValue}`;
    for (const key of [
      'questionType',
      'hasAnswer',
      'correctValue',
      'minValue',
      'maxValue',
      'explanation',
      'dependency',
      'dependenceValue',
    ])
      delete parameter[key];
    request.parameter = parameter;
  }
  return request;
};

const answerRequest = (data: Partial<Hierarchy>): any => {
  const request: any = {};
  if (data.keywords !== undefined) request.title = data.keywords;
  if (data.order !== undefined) request.order = data.order;
  if (data.parameter !== undefined) {
    const parameter = { ...(data.parameter ?? {}) };
    if ('isCorrect' in parameter) request.isCorrect = !!parameter.isCorrect;
    delete parameter.isCorrect;
    request.parameter = parameter;
  }
  return request;
};

const saveImage = async (
  kind: ItemKind,
  id: string,
  image: string | null | undefined,
  authHeaderType: EndpointAuthorisationType
): Promise<void> => {
  if (image && kind !== 'choice') {
    await apiExecutePost<any>(
      `/${kind}/${id}/${EndpointType.MEDIA}/`,
      { type: 'image', data: image },
      authHeaderType
    );
  }
};

/**
 * Create a question (no parentId), an answer option (moderator) or a free answer (participant).
 */
export const postHierarchy = async (
  taskId: string,
  data: Partial<Hierarchy>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy> => {
  if (!data.parentId) {
    const question = await apiExecutePost<any>(
      `/${EndpointType.TASK}/${taskId}/${EndpointType.QUESTION}/`,
      questionRequest(data),
      authHeaderType
    );
    await saveImage('question', question.id, data.image, authHeaderType);
    return {
      ...convertQuestionToHierarchy(question),
      image: data.image ?? null,
    };
  }
  if (authHeaderType === EndpointAuthorisationType.PARTICIPANT) {
    const choice = await apiExecutePost<any>(
      `/${EndpointType.QUESTION}/${data.parentId}/${EndpointType.CHOICE}/`,
      { value: data.keywords ?? '' },
      authHeaderType
    );
    return convertChoiceToHierarchy(choice);
  }
  const answer = await apiExecutePost<any>(
    `/${EndpointType.QUESTION}/${data.parentId}/${EndpointType.ANSWER}/`,
    answerRequest(data),
    authHeaderType
  );
  await saveImage('answer', answer.id, data.image, authHeaderType);
  return {
    ...convertAnswerToHierarchy(answer, data.parentId),
    image: data.image ?? null,
  };
};

const kindOf = (
  data: Partial<Hierarchy>,
  authHeaderType: EndpointAuthorisationType
): ItemKind => {
  if (data.id && itemKind[data.id]) return itemKind[data.id];
  if (!data.parentId) return 'question';
  return authHeaderType === EndpointAuthorisationType.PARTICIPANT
    ? 'choice'
    : 'answer';
};

export const putHierarchy = async (
  data: Partial<Hierarchy>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy> => {
  const kind = kindOf(data, authHeaderType);
  if (kind === 'choice') {
    const choice = await apiExecutePut<any>(
      `/${EndpointType.CHOICE}/`,
      { id: data.id, value: data.keywords },
      authHeaderType
    );
    return convertChoiceToHierarchy(choice);
  }
  const request =
    kind === 'question' ? questionRequest(data) : answerRequest(data);
  request.id = data.id;
  const result = await apiExecutePut<any>(`/${kind}/`, request, authHeaderType);
  if (data.image !== undefined && data.id)
    await saveImage(kind, data.id, data.image, authHeaderType);
  const hierarchy =
    kind === 'question'
      ? convertQuestionToHierarchy(result)
      : convertAnswerToHierarchy(
          result,
          data.parentId ?? answerQuestion[result.id]
        );
  hierarchy.image = data.image ?? null;
  return hierarchy;
};

export const deleteHierarchy = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  const kind =
    itemKind[id] ??
    (authHeaderType === EndpointAuthorisationType.PARTICIPANT
      ? 'choice'
      : 'question');
  return await apiExecuteDelete<any>(
    `/${kind}/${id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
};

/** free answers of participants were ideas in v1 */
export const deleteIdea = deleteHierarchy;

/** copy a question with its answer options */
export const clone = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Hierarchy> => {
  const question = await apiExecuteGetHandled<any>(
    `/${EndpointType.QUESTION}/${id}/`,
    null,
    authHeaderType
  );
  const copy = await apiExecutePost<any>(
    `/${EndpointType.TASK}/${question.taskId ?? question.task_id}/${
      EndpointType.QUESTION
    }/`,
    {
      title: question.title,
      description: question.description,
      hint: question.hint,
      explanation: question.explanation,
      answerType: question.answerType,
      hasCorrectAnswer: question.hasCorrectAnswer,
      correctAnswer: question.correctAnswer,
      minValue: question.minValue,
      maxValue: question.maxValue,
      points: question.points,
      order: (question.order ?? 0) + 1,
      parameter: question.parameter,
      answers: (question.answers ?? []).map((answer: any) => {
        return {
          title: answer.title,
          isCorrect: answer.isCorrect,
          order: answer.order,
          parameter: answer.parameter,
        };
      }),
    },
    authHeaderType
  );
  return convertQuestionToHierarchy(copy);
};

/* ------------------------------------------------------------------------ */
/* chosen answers in the vote shape                                          */
/* ------------------------------------------------------------------------ */

/** chosen answers of the participant (or all for moderators) in the task */
export const registerGetVotes = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Vote[]> => {
  return cashService.registerSimplifiedGet<Vote[]>(
    taskChoicesUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (choices: any[]) => convertChoicesToVotes(choices)
  );
};

export const deregisterGetVotes = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(taskChoicesUrl(taskId), callback);
};

/** chosen answers for the answer options of a question */
export const registerGetHierarchyVotes = (
  questionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Vote[]> => {
  return cashService.registerSimplifiedGet<Vote[]>(
    choicesUrl(questionId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (choices: any[]) => convertChoicesToVotes(choices),
    null,
    'votes::'
  );
};

export const deregisterGetHierarchyVotes = (
  questionId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`votes::${choicesUrl(questionId)}`, callback);
};

const questionOfAnswer = async (
  answerId: string,
  authHeaderType: EndpointAuthorisationType
): Promise<string> => {
  if (!answerQuestion[answerId]) {
    const answer = await apiExecuteGetHandled<any>(
      `/${EndpointType.ANSWER}/${answerId}/`,
      null,
      authHeaderType
    );
    if (answer?.questionId) answerQuestion[answerId] = answer.questionId;
  }
  return answerQuestion[answerId];
};

/**
 * Choose an answer option (former vote on the answer option). The answer is added to the choice of the
 * participant for the question (one choice per participant and question); rating / detailRating are kept.
 */
export const postVote = async (
  taskId: string,
  data: Partial<Vote>,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<Vote> => {
  const answerId = data.ideaId as string;
  const questionId = await questionOfAnswer(answerId, authHeaderType);
  const choices = await apiExecuteGetHandled<any[]>(
    choicesUrl(questionId),
    [],
    authHeaderType
  );
  const own = (choices ?? []).find((choice) => choice.answers);
  const answer = {
    id: answerId,
    rating: data.rating ?? 1,
    detailRating: data.detailRating ?? data.rating ?? 1,
  };
  let choice: any;
  if (own) {
    const answers = (own.answers ?? [])
      .filter((item: any) => item.id !== answerId)
      .map((item: any) => {
        return {
          id: item.id,
          rating: item.rating,
          detailRating: item.detailRating,
        };
      });
    answers.push(answer);
    choice = await apiExecutePut<any>(
      `/${EndpointType.CHOICE}/`,
      { id: own.id, answers: answers },
      authHeaderType
    );
  } else {
    choice = await apiExecutePost<any>(
      `/${EndpointType.QUESTION}/${questionId}/${EndpointType.CHOICE}/`,
      { answers: [answer] },
      authHeaderType
    );
  }
  cashService.refreshCash(taskChoicesUrl(taskId));
  return (
    convertChoicesToVotes([choice]).find((vote) => vote.ideaId === answerId) ??
    (data as Vote)
  );
};

/** change the rating of a chosen answer */
export const putVote = async (
  taskId: string,
  data: Partial<Vote>,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<Vote> => postVote(taskId, data, authHeaderType);

/** remove a chosen answer (vote id = "choiceId|answerId") */
export const deleteVote = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<boolean> => {
  const [choiceId, answerId] = id.split('|');
  const choice = await apiExecuteGetHandled<any>(
    `/${EndpointType.CHOICE}/${choiceId}/`,
    null,
    authHeaderType
  );
  if (!choice) return false;
  const answers = (choice.answers ?? [])
    .filter((item: any) => item.id !== answerId)
    .map((item: any) => {
      return {
        id: item.id,
        rating: item.rating,
        detailRating: item.detailRating,
      };
    });
  await apiExecutePut<any>(
    `/${EndpointType.CHOICE}/`,
    { id: choiceId, answers: answers },
    authHeaderType
  );
  return true;
};

/* ------------------------------------------------------------------------ */
/* results                                                                   */
/* ------------------------------------------------------------------------ */

/** per question: sum of the ratings of the chosen answers and number of participants */
export const registerGetParentResult = (
  taskId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<VoteResult[]> => {
  return cashService.registerSimplifiedGet<VoteResult[]>(
    taskChoicesUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (choices: any[]) => {
      const questions = await apiExecuteGetHandled<any[]>(
        questionsUrl(taskId),
        [],
        authHeaderType
      );
      return (questions ?? []).map((question) => {
        const questionChoices = (choices ?? []).filter(
          (choice) =>
            choice.questionId === question.id &&
            (choice.answers ?? []).length > 0
        );
        const answers = questionChoices.flatMap(
          (choice) => choice.answers ?? []
        );
        const participants = new Set(
          questionChoices.map((choice) => choice.participantId)
        );
        return {
          idea: convertQuestionToHierarchy(question),
          ratingSum: answers.reduce(
            (sum, answer) => sum + (answer.rating ?? 1),
            0
          ),
          detailRatingSum: answers.reduce(
            (sum, answer) => sum + (answer.detailRating ?? answer.rating ?? 1),
            0
          ),
          countParticipant: participants.size,
          avatarList: questionChoices
            .filter((choice) => choice.avatar)
            .map((choice) => choice.avatar as Avatar),
        } as VoteResult;
      });
    },
    null,
    'parent::'
  );
};

export const deregisterGetParentResult = (
  taskId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`parent::${taskChoicesUrl(taskId)}`, callback);
};

/** per answer option and rating: number of participants (former vote_result_hierarchy_detail) */
export const registerGetHierarchyResultDetail = (
  questionId: string,
  callback: (result: any) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<VoteResultDetail[]> => {
  return cashService.registerSimplifiedGet<VoteResultDetail[]>(
    choicesUrl(questionId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (choices: any[]) => {
      const answers = await apiExecuteGetHandled<any[]>(
        answersUrl(questionId),
        [],
        authHeaderType
      );
      const result: VoteResultDetail[] = [];
      for (const answer of answers ?? []) {
        const idea = convertAnswerToHierarchy(answer, questionId);
        const groups: { [key: string]: VoteResultDetail } = {};
        for (const choice of choices ?? []) {
          for (const chosen of choice.answers ?? []) {
            if (chosen.id !== answer.id) continue;
            const rating = chosen.rating ?? 1;
            const detailRating = chosen.detailRating ?? rating;
            const key = `${rating}|${detailRating}`;
            if (!groups[key])
              groups[key] = {
                idea: idea,
                rating: rating,
                detailRating: detailRating,
                ratingSum: 0,
                detailRatingSum: 0,
                countParticipant: 0,
                avatarList: [],
              };
            groups[key].countParticipant++;
            groups[key].ratingSum += rating;
            groups[key].detailRatingSum += detailRating;
            if (choice.avatar) groups[key].avatarList.push(choice.avatar);
          }
        }
        const items = Object.values(groups);
        if (items.length === 0)
          items.push({
            idea: idea,
            rating: 0,
            detailRating: 0,
            ratingSum: 0,
            detailRatingSum: 0,
            countParticipant: 0,
            avatarList: [],
          });
        result.push(...items);
      }
      return result;
    },
    null,
    'detail::'
  );
};

export const deregisterGetHierarchyResultDetail = (
  questionId: string,
  callback: (result: any) => void
): void => {
  cashService.deregisterGet(`detail::${choicesUrl(questionId)}`, callback);
};
