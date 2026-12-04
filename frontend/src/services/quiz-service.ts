import {
  apiExecuteDelete,
  apiExecuteGetHandled,
  apiExecutePost,
  apiExecutePut,
} from '@/services/api';
import EndpointType from '@/types/enum/EndpointType';
import EndpointAuthorisationType from '@/types/enum/EndpointAuthorisationType';
import * as cashService from '@/services/cash-service';
import * as syncService from '@/services/sync-service';
import { convertState } from '@/services/task-participant-service';
import { Task } from '@/types/api/Task';
import { TaskParticipantState } from '@/types/api/TaskParticipantState';
import { TaskParticipantIterationStep } from '@/types/api/TaskParticipantIterationStep';
import TaskParticipantIterationStepStatesType from '@/types/enum/TaskParticipantIterationStepStatesType';
import { filterCounted } from '@/utils/moderatorData';
import {
  Answer,
  Choice,
  ChoiceInput,
  getQuestionResultStorageFromQuestionType,
  Question,
  QuestionResult,
  QuestionResultStorage,
  QuestionType,
} from '@/modules/information/quiz/types/Question';

/*
 * Questions, answer options and answers of the participants of the quiz family (quiz, survey, talk,
 * brainhex, personalityTest):
 * - question: /task/{taskId}/questions, /question (incl. its answer options)
 * - answer option: /question/{questionId}/answers, /answer
 * - answer of a participant (choice_question + choice_answer): /task/{taskId}/choices,
 *   /question/{questionId}/choices, /choice (participants only read their own choices)
 * - image / link of a question or answer option: media (question.mediaId, answer.mediaId)
 */

/** modules whose content is stored as question / answer / choice */
export const QUIZ_MODULES = [
  'quiz',
  'survey',
  'talk',
  'brainhex',
  'personalityTest',
];

/** true if the task contains a module of the quiz family */
export const isQuizTask = (task: Task | null | undefined): boolean =>
  !!task &&
  Array.isArray(task.modules) &&
  task.modules.some((module) => QUIZ_MODULES.includes(module?.name));

/* ------------------------------------------------------------------------ */
/* api data                                                                  */
/* ------------------------------------------------------------------------ */

/** answer option as delivered by the API */
type ApiAnswer = Omit<Answer, 'image' | 'link'>;

/** question as delivered by the API (questionType is called answerType) */
type ApiQuestion = Omit<
  Question,
  'questionType' | 'image' | 'link' | 'answers'
> & {
  answerType: QuestionType;
  answers: ApiAnswer[];
};

type ApiAnswerRequest = Partial<Omit<ApiAnswer, 'mediaId'>>;
type ApiQuestionRequest = Partial<
  Omit<ApiQuestion, 'mediaId' | 'answers'> & { answers: ApiAnswerRequest[] }
>;

interface ApiMedia {
  id: string;
  type: string;
  data: string | null;
  url: string | null;
}

/** item with a media (question or answer option) */
interface MediaItem {
  id: string | null;
  mediaId: string | null;
  image: string | null;
  link: string | null;
}

const questionsUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.QUESTIONS}/`;
const choicesUrl = (questionId: string): string =>
  `/${EndpointType.QUESTION}/${questionId}/${EndpointType.CHOICES}/`;
const taskChoicesUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.CHOICES}/`;
const taskStatesUrl = (taskId: string): string =>
  `/${EndpointType.TASK}/${taskId}/${EndpointType.STATE}`;
const COUNTED_STATES_PREFIX = 'counted::';

const convertAnswer = (answer: ApiAnswer): Answer => {
  return {
    id: answer.id,
    questionId: answer.questionId,
    title: answer.title ?? '',
    isCorrect: !!answer.isCorrect,
    order: answer.order ?? 0,
    mediaId: answer.mediaId ?? null,
    image: null,
    link: null,
    parameter: answer.parameter ?? {},
  };
};

const convertQuestion = (question: ApiQuestion): Question => {
  return {
    id: question.id,
    taskId: question.taskId,
    title: question.title ?? '',
    description: question.description ?? null,
    hint: question.hint ?? null,
    explanation: question.explanation ?? null,
    questionType: question.answerType ?? QuestionType.MULTIPLECHOICE,
    hasCorrectAnswer: !!question.hasCorrectAnswer,
    correctAnswer: question.correctAnswer ?? null,
    dependenceQuestionId: question.dependenceQuestionId ?? null,
    dependenceAnswer: question.dependenceAnswer ?? null,
    minValue: question.minValue ?? null,
    maxValue: question.maxValue ?? null,
    points: question.points ?? null,
    order: question.order ?? 0,
    mediaId: question.mediaId ?? null,
    image: null,
    link: null,
    parameter: question.parameter ?? {},
    answers: (question.answers ?? [])
      .map(convertAnswer)
      .sort((a, b) => a.order - b.order),
  };
};

/**
 * Loaded media (image data can be large): reused when the question list is reloaded.
 * Cleared when the change feed reports changed questions / media (task config group).
 */
const mediaCache: { [mediaId: string]: Promise<ApiMedia | null> } = {};
syncService.onChanges((changes) => {
  if (Object.keys(changes).some((scope) => scope.endsWith(':config'))) {
    for (const key of Object.keys(mediaCache)) delete mediaCache[key];
  }
});

const getMedia = (
  mediaId: string,
  authHeaderType: EndpointAuthorisationType
): Promise<ApiMedia | null> => {
  if (!(mediaId in mediaCache)) {
    mediaCache[mediaId] = apiExecuteGetHandled<ApiMedia | null>(
      `/${EndpointType.MEDIA}/${mediaId}/`,
      null,
      authHeaderType
    );
  }
  return mediaCache[mediaId];
};

/** load image / link of the media of the items */
const loadMedia = async <T extends MediaItem>(
  items: T[],
  authHeaderType: EndpointAuthorisationType
): Promise<T[]> => {
  await Promise.all(
    items
      .filter((item) => item.mediaId)
      .map(async (item) => {
        const media = await getMedia(item.mediaId as string, authHeaderType);
        item.image = media?.data ?? null;
        item.link = media?.url ?? null;
      })
  );
  return items;
};

const convertQuestionList = async (
  questions: ApiQuestion[],
  authHeaderType: EndpointAuthorisationType
): Promise<Question[]> => {
  const result = (questions ?? []).map(convertQuestion);
  await loadMedia(result, authHeaderType);
  await loadMedia(
    result.flatMap((question) => question.answers),
    authHeaderType
  );
  return result;
};

const mediaType = (url: string): string =>
  /youtube\.com|youtu\.be|vimeo\.com|\.(mp4|webm|ogv)([?#]|$)/i.test(url)
    ? 'video'
    : 'image';

/** create, replace or delete the media (image or link) of a question or answer option */
const saveMedia = async (
  type: EndpointType.QUESTION | EndpointType.ANSWER,
  item: MediaItem,
  authHeaderType: EndpointAuthorisationType
): Promise<void> => {
  if (!item.id) return;
  if (item.mediaId) delete mediaCache[item.mediaId];
  const url = `/${type}/${item.id}/${EndpointType.MEDIA}/`;
  if (item.image) {
    await apiExecutePost<ApiMedia>(
      url,
      { type: 'image', data: item.image, url: null },
      authHeaderType
    );
  } else if (item.link) {
    await apiExecutePost<ApiMedia>(
      url,
      { type: mediaType(item.link), data: null, url: item.link },
      authHeaderType
    );
  } else if (item.mediaId) {
    await apiExecuteDelete<boolean>(
      `/${EndpointType.MEDIA}/${item.mediaId}/`,
      null,
      authHeaderType,
      false
    );
  }
};

const answerRequest = (data: Partial<Answer>): ApiAnswerRequest => {
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  const { image, link, mediaId, ...request } = data;
  return request;
};

const questionRequest = (data: QuestionInput): ApiQuestionRequest => {
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  const { questionType, image, link, mediaId, answers, ...request } = data;
  const result: ApiQuestionRequest = request;
  if (questionType !== undefined) result.answerType = questionType;
  return result;
};

/* ------------------------------------------------------------------------ */
/* questions and answer options                                              */
/* ------------------------------------------------------------------------ */

/** data for creating a question incl. its answer options */
export type QuestionInput = Partial<Omit<Question, 'answers'>> & {
  answers?: Partial<Answer>[];
};

/** cash entry of the questions of a task (see registerGetQuestions) */
export type QuestionsCashEntry = cashService.CashEntry<
  ApiQuestion[],
  Question[]
>;

/**
 * Questions of the task (ordered) with their answer options and the content of their media.
 */
export const registerGetQuestions = (
  taskId: string,
  callback: (questions: Question[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): QuestionsCashEntry => {
  return cashService.registerGet<ApiQuestion[], Question[]>(
    questionsUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (questions: ApiQuestion[]) =>
      convertQuestionList(questions, authHeaderType)
  );
};

export const deregisterGetQuestions = (
  taskId: string,
  callback: (questions: Question[]) => void
): void => {
  cashService.deregisterGet(questionsUrl(taskId), callback);
};

export const refreshQuestions = (taskId: string): void => {
  cashService.refreshCash(questionsUrl(taskId));
};

/**
 * Create a question. Answer options in data.answers are created together with the question
 * (incl. their image / link).
 */
export const postQuestion = async (
  taskId: string,
  data: QuestionInput,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Question> => {
  const request = questionRequest(data);
  if (data.answers) request.answers = data.answers.map(answerRequest);
  const question = convertQuestion(
    await apiExecutePost<ApiQuestion>(
      `/${EndpointType.TASK}/${taskId}/${EndpointType.QUESTION}/`,
      request,
      authHeaderType
    )
  );
  question.image = data.image ?? null;
  question.link = data.link ?? null;
  await saveMedia(EndpointType.QUESTION, question, authHeaderType);
  if (data.answers) {
    for (let index = 0; index < question.answers.length; index++) {
      const answer = question.answers[index];
      const source = data.answers.find((item) => item.order === answer.order);
      answer.image = source?.image ?? null;
      answer.link = source?.link ?? null;
      await saveMedia(EndpointType.ANSWER, answer, authHeaderType);
    }
  }
  return question;
};

/**
 * Change a question (without its answer options). If image or link are part of data, the media is
 * replaced (or deleted if both are empty).
 */
export const putQuestion = async (
  data: Partial<Question> & { id: string },
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Question> => {
  const question = convertQuestion(
    await apiExecutePut<ApiQuestion>(
      `/${EndpointType.QUESTION}/`,
      questionRequest(data),
      authHeaderType
    )
  );
  if (data.image !== undefined || data.link !== undefined) {
    await saveMedia(
      EndpointType.QUESTION,
      {
        id: data.id,
        mediaId: question.mediaId,
        image: data.image ?? null,
        link: data.link ?? null,
      },
      authHeaderType
    );
  }
  question.image = data.image ?? null;
  question.link = data.link ?? null;
  return question;
};

/** delete a question incl. its answer options and the choices of the participants */
export const deleteQuestion = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  return await apiExecuteDelete<boolean>(
    `/${EndpointType.QUESTION}/${id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
};

/** copy a question with its answer options (without media) behind the original question */
export const cloneQuestion = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Question | null> => {
  const original = await apiExecuteGetHandled<ApiQuestion | null>(
    `/${EndpointType.QUESTION}/${id}/`,
    null,
    authHeaderType
  );
  if (!original?.taskId) return null;
  const question = convertQuestion(original);
  return await postQuestion(
    original.taskId,
    {
      ...question,
      id: null,
      order: question.order + 1,
      answers: question.answers.map((answer) => {
        return { ...answer, id: null, questionId: null };
      }),
    },
    authHeaderType
  );
};

/** create an answer option incl. its image / link */
export const postAnswer = async (
  questionId: string,
  data: Partial<Answer>,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Answer> => {
  const answer = convertAnswer(
    await apiExecutePost<ApiAnswer>(
      `/${EndpointType.QUESTION}/${questionId}/${EndpointType.ANSWER}/`,
      answerRequest(data),
      authHeaderType
    )
  );
  answer.image = data.image ?? null;
  answer.link = data.link ?? null;
  await saveMedia(EndpointType.ANSWER, answer, authHeaderType);
  return answer;
};

/**
 * Change an answer option. If image or link are part of data, the media is replaced (or deleted if
 * both are empty).
 */
export const putAnswer = async (
  data: Partial<Answer> & { id: string },
  authHeaderType = EndpointAuthorisationType.MODERATOR
): Promise<Answer> => {
  const answer = convertAnswer(
    await apiExecutePut<ApiAnswer>(
      `/${EndpointType.ANSWER}/`,
      answerRequest(data),
      authHeaderType
    )
  );
  if (data.image !== undefined || data.link !== undefined) {
    await saveMedia(
      EndpointType.ANSWER,
      {
        id: data.id,
        mediaId: answer.mediaId,
        image: data.image ?? null,
        link: data.link ?? null,
      },
      authHeaderType
    );
  }
  answer.image = data.image ?? null;
  answer.link = data.link ?? null;
  return answer;
};

/** delete an answer option incl. the choices of it */
export const deleteAnswer = async (
  id: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  confirmCheck = true
): Promise<boolean> => {
  return await apiExecuteDelete<boolean>(
    `/${EndpointType.ANSWER}/${id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
};

/* ------------------------------------------------------------------------ */
/* answers of the participants (choices)                                     */
/* ------------------------------------------------------------------------ */

const sortChoices = async (choices: Choice[]): Promise<Choice[]> =>
  (choices ?? []).map((choice) => {
    choice.answers = (choice.answers ?? []).sort(
      (a, b) => (a.rating ?? 0) - (b.rating ?? 0)
    );
    return choice;
  });

/**
 * Choices of all questions of the task (participants: only their own choices).
 * The chosen answer options of a choice are sorted by rating.
 */
export const registerGetTaskChoices = (
  taskId: string,
  callback: (choices: Choice[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Choice[]> => {
  return cashService.registerSimplifiedGet<Choice[]>(
    taskChoicesUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    sortChoices
  );
};

export const deregisterGetTaskChoices = (
  taskId: string,
  callback: (choices: Choice[]) => void
): void => {
  cashService.deregisterGet(taskChoicesUrl(taskId), callback);
};

export const refreshTaskChoices = (taskId: string): void => {
  cashService.refreshCash(taskChoicesUrl(taskId));
};

/**
 * Choices of a question (participants: only their own choice).
 * The chosen answer options of a choice are sorted by rating.
 */
export const registerGetQuestionChoices = (
  questionId: string,
  callback: (choices: Choice[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<Choice[]> => {
  return cashService.registerSimplifiedGet<Choice[]>(
    choicesUrl(questionId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    sortChoices
  );
};

/**
 * Load the choices of a question in advance (e.g. the next question of the participant).
 */
export const prefetchQuestionChoices = (
  questionId: string,
  authHeaderType = EndpointAuthorisationType.MODERATOR
): void => {
  cashService.prefetchGet<Choice[], Choice[]>(
    choicesUrl(questionId),
    [],
    authHeaderType,
    sortChoices
  );
};

export const deregisterGetQuestionChoices = (
  questionId: string,
  callback: (choices: Choice[]) => void
): void => {
  cashService.deregisterGet(choicesUrl(questionId), callback);
};

export const refreshQuestionChoices = (questionId: string): void => {
  cashService.refreshCash(choicesUrl(questionId));
};

const refreshChoices = (taskId: string | null, questionId: string): void => {
  refreshQuestionChoices(questionId);
  if (taskId) refreshTaskChoices(taskId);
};

/**
 * Create the choice of the acting participant for a question (one choice per participant and question).
 * The task choices are refreshed if taskId is given.
 */
export const postChoice = async (
  taskId: string | null,
  questionId: string,
  data: ChoiceInput,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<Choice> => {
  const choice = await apiExecutePost<Choice>(
    `/${EndpointType.QUESTION}/${questionId}/${EndpointType.CHOICE}/`,
    data,
    authHeaderType
  );
  refreshChoices(taskId, questionId);
  return choice;
};

/**
 * Change a choice (only the given fields; answers replaces the chosen answer options).
 * The task choices are refreshed if taskId is given.
 */
export const putChoice = async (
  taskId: string | null,
  choice: Choice,
  data: ChoiceInput,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT
): Promise<Choice> => {
  const result = await apiExecutePut<Choice>(
    `/${EndpointType.CHOICE}/`,
    { ...data, id: choice.id },
    authHeaderType
  );
  refreshChoices(taskId, choice.questionId);
  return result;
};

/**
 * Delete a choice. The task choices are refreshed if taskId is given.
 */
export const deleteChoice = async (
  taskId: string | null,
  choice: Choice,
  authHeaderType = EndpointAuthorisationType.PARTICIPANT,
  confirmCheck = false
): Promise<boolean> => {
  const result = await apiExecuteDelete<boolean>(
    `/${EndpointType.CHOICE}/${choice.id}/`,
    null,
    authHeaderType,
    confirmCheck
  );
  refreshChoices(taskId, choice.questionId);
  return result;
};

/** ids of the chosen answer options of a choice (sorted by rating) */
export const getChosenAnswerIds = (
  choice: Choice | null | undefined
): string[] => (choice?.answers ?? []).map((answer) => answer.id);

/* ------------------------------------------------------------------------ */
/* progress of the participants                                              */
/* ------------------------------------------------------------------------ */

/**
 * Task states (task_state) of the participants which count in results and statistics: data of
 * moderators (tests) only if task.includeModerator is set (see utils/moderatorData).
 */
export const registerGetCountedTaskStates = (
  taskId: string,
  callback: (states: TaskParticipantState[]) => void,
  authHeaderType = EndpointAuthorisationType.MODERATOR,
  maxDelaySeconds = 60 * 5
): cashService.SimplifiedCashEntry<TaskParticipantState[]> => {
  return cashService.registerSimplifiedGet<TaskParticipantState[]>(
    taskStatesUrl(taskId),
    callback,
    [],
    authHeaderType,
    maxDelaySeconds,
    async (states: Parameters<typeof convertState>[0][]) => {
      const task = await apiExecuteGetHandled<Task | null>(
        `/${EndpointType.TASK}/${taskId}/`,
        null,
        authHeaderType
      );
      return filterCounted((states ?? []).map(convertState), task);
    },
    null,
    COUNTED_STATES_PREFIX
  );
};

export const deregisterGetCountedTaskStates = (
  taskId: string,
  callback: (states: TaskParticipantState[]) => void
): void => {
  cashService.deregisterGet(
    `${COUNTED_STATES_PREFIX}${taskStatesUrl(taskId)}`,
    callback
  );
};

/* ------------------------------------------------------------------------ */
/* results                                                                   */
/* ------------------------------------------------------------------------ */

const emptyResult = (
  id: string,
  title: string,
  order: number,
  hasCorrectAnswer: boolean
): QuestionResult => {
  return {
    id: id,
    title: title,
    description: null,
    order: order,
    hasCorrectAnswer: hasCorrectAnswer,
    isCorrect: false,
    rating: 0,
    ratingSum: 0,
    detailRatingSum: 0,
    countParticipant: 0,
    avatarList: [],
    timestamp: null,
  };
};

const addChoice = (
  result: QuestionResult,
  choice: Choice,
  rating = 1,
  detailRating = rating
): void => {
  result.countParticipant++;
  result.ratingSum += rating;
  result.detailRatingSum += detailRating;
  if (choice.avatar) result.avatarList.push(choice.avatar);
  if (
    choice.timestamp &&
    (!result.timestamp || choice.timestamp < result.timestamp)
  )
    result.timestamp = choice.timestamp;
};

/**
 * Result of a question with answer options: one entry per answer option and rating
 * (order questions: rating = chosen position) with the number of participants.
 * Answer options nobody chose are contained with countParticipant 0.
 */
export const getAnswerResults = (
  question: Question,
  choices: Choice[]
): QuestionResult[] => {
  const result: QuestionResult[] = [];
  const questionChoices = choices.filter(
    (choice) => choice.questionId === question.id
  );
  for (const answer of question.answers) {
    if (!answer.id) continue;
    const groups: { [key: string]: QuestionResult } = {};
    for (const choice of questionChoices) {
      for (const chosen of choice.answers) {
        if (chosen.id !== answer.id) continue;
        const rating = chosen.rating ?? 1;
        const detailRating = chosen.detailRating ?? rating;
        const key = `${rating}|${detailRating}`;
        if (!groups[key]) {
          groups[key] = emptyResult(
            answer.id,
            answer.title,
            answer.order,
            question.hasCorrectAnswer
          );
          groups[key].isCorrect = answer.isCorrect;
          groups[key].rating = rating;
        }
        addChoice(groups[key], choice, rating, detailRating);
      }
    }
    const items = Object.values(groups);
    if (items.length === 0) {
      const item = emptyResult(
        answer.id,
        answer.title,
        answer.order,
        question.hasCorrectAnswer
      );
      item.isCorrect = answer.isCorrect;
      items.push(item);
    }
    result.push(...items);
  }
  return result;
};

/**
 * Result of a question with free answers (choice.value): one entry per distinct value (sorted
 * alphabetically) with the number of participants. isCorrect is set if the question has a correct answer.
 * If a participant entered a title for a long answer, the title is the result title and the value its description.
 */
export const getValueResults = (
  question: Question,
  choices: Choice[]
): QuestionResult[] => {
  const groups: { [value: string]: QuestionResult } = {};
  for (const choice of choices) {
    if (
      choice.questionId !== question.id ||
      choice.value === null ||
      choice.value === undefined
    )
      continue;
    const value = choice.value;
    if (!groups[value]) {
      groups[value] = emptyResult(value, value, 0, question.hasCorrectAnswer);
      groups[value].isCorrect =
        question.correctAnswer !== null && value === question.correctAnswer;
    }
    if (choice.title && !groups[value].description) {
      groups[value].title = choice.title;
      groups[value].description = value;
    }
    addChoice(groups[value], choice);
  }
  return Object.values(groups)
    .sort((a, b) => a.title.localeCompare(b.title))
    .map((item, index) => {
      item.order = index;
      return item;
    });
};

/**
 * Result of a question (answer options or free answers depending on the question type).
 */
export const getQuestionResult = (
  question: Question,
  choices: Choice[]
): QuestionResult[] => {
  if (
    getQuestionResultStorageFromQuestionType(question.questionType) ===
    QuestionResultStorage.ANSWERS
  )
    return getAnswerResults(question, choices);
  return getValueResults(question, choices);
};

/**
 * Result per question: number of participants who answered the question (ratingSum / detailRatingSum:
 * sum of the ratings of the chosen answer options, number of answers for free answers).
 */
export const getQuestionsResult = (
  questions: Question[],
  choices: Choice[]
): QuestionResult[] => {
  return questions
    .filter((question) => question.id)
    .map((question) => {
      const item = emptyResult(
        question.id as string,
        question.title,
        question.order,
        question.hasCorrectAnswer
      );
      item.description = question.description;
      const isAnswerQuestion =
        getQuestionResultStorageFromQuestionType(question.questionType) ===
        QuestionResultStorage.ANSWERS;
      const participants = new Set<string>();
      for (const choice of choices) {
        if (choice.questionId !== question.id) continue;
        if (isAnswerQuestion) {
          if (choice.answers.length === 0) continue;
          for (const chosen of choice.answers) {
            item.ratingSum += chosen.rating ?? 1;
            item.detailRatingSum += chosen.detailRating ?? chosen.rating ?? 1;
          }
          participants.add(choice.participantId);
          if (choice.avatar) item.avatarList.push(choice.avatar);
        } else if (choice.value !== null && choice.value !== undefined) {
          addChoice(item, choice);
        }
      }
      if (isAnswerQuestion) item.countParticipant = participants.size;
      return item;
    });
};

const questionResult = (question: Question): QuestionResult => {
  const item = emptyResult(
    question.id as string,
    question.title,
    question.order,
    question.hasCorrectAnswer
  );
  item.description = question.description;
  return item;
};

/**
 * Result per question and correctness from the final tracking steps of the participants
 * (step.ideaId = question id): one entry for the correct and one for the wrong answers of a question.
 */
export const getCorrectnessResults = (
  questions: Question[],
  steps: TaskParticipantIterationStep[]
): QuestionResult[] => {
  const result: QuestionResult[] = [];
  for (const step of steps) {
    const question = questions.find((item) => item.id === step.ideaId);
    if (!question) continue;
    const isCorrect =
      step.state === TaskParticipantIterationStepStatesType.CORRECT;
    let item = result.find(
      (exist) => exist.id === question.id && exist.isCorrect === isCorrect
    );
    if (!item) {
      item = questionResult(question);
      item.isCorrect = isCorrect;
      result.push(item);
    }
    item.ratingSum++;
    item.detailRatingSum++;
    item.countParticipant++;
  }
  return result;
};

/**
 * Number of participants per question from the final tracking steps of the participants
 * (step.ideaId = question id).
 */
export const getParticipationResults = (
  questions: Question[],
  steps: TaskParticipantIterationStep[]
): QuestionResult[] => {
  return questions
    .filter((question) => question.id)
    .map((question) => {
      const item = questionResult(question);
      const count = steps.filter((step) => step.ideaId === question.id).length;
      item.ratingSum = count;
      item.detailRatingSum = count;
      item.countParticipant = count;
      return item;
    });
};
