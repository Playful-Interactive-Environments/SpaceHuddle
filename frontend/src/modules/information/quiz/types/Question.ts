import { Avatar } from '@/types/api/Participant';

export enum QuestionType {
  MULTIPLECHOICE = 'multiplechoice',
  SINGLECHOICE = 'singlechoice',
  RATING = 'rating',
  ORDER = 'order',
  SLIDER = 'slider',
  NUMBER = 'number',
  TEXT = 'text',
  IMAGE = 'image',
  INFO = 'info',
  YESNO = 'yesno',
}

export const SurveyQuestionType: QuestionType[] = [
  QuestionType.INFO,
  QuestionType.MULTIPLECHOICE,
  QuestionType.SINGLECHOICE,
  QuestionType.RATING,
  QuestionType.ORDER,
  QuestionType.SLIDER,
  QuestionType.NUMBER,
  QuestionType.TEXT,
];
export const QuizQuestionType: QuestionType[] = [
  QuestionType.INFO,
  QuestionType.MULTIPLECHOICE,
  QuestionType.SINGLECHOICE,
  QuestionType.ORDER,
  QuestionType.SLIDER,
  QuestionType.NUMBER,
];

/**
 * Where the answer of a participant to a question is stored in the choice.
 */
export enum QuestionResultStorage {
  // chosen answer options (choice.answers)
  ANSWERS = 'answers',
  // free value (choice.value)
  VALUE = 'value',
}

/**
 * Module specific settings of a question or answer option (column parameter).
 */
export interface QuestionParameter {
  // personalityTest: result type the question / answer option counts for
  resultType?: string;
  // former brainhex module (not offered any more): player type the question / answer option counts for
  playerType?: string;
}

/**
 * Answer option of a question (table answer).
 */
export interface Answer {
  // null as long as the answer option is not saved
  id: string | null;
  questionId: string | null;
  title: string;
  isCorrect: boolean;
  order: number;
  mediaId: string | null;
  // content of the media: image (base64 data) or link (url)
  image: string | null;
  link: string | null;
  parameter: QuestionParameter;
}

/**
 * Question of a quiz, survey, talk or personality test (table question).
 */
export interface Question {
  // null as long as the question is not saved
  id: string | null;
  taskId: string | null;
  title: string;
  description: string | null;
  hint: string | null;
  explanation: string | null;
  questionType: QuestionType;
  hasCorrectAnswer: boolean;
  // correct value of questions without answer options (e.g. number, slider)
  correctAnswer: string | null;
  // the question is only shown if the participant answered the question dependenceQuestionId with
  // dependenceAnswer (answer id or value)
  dependenceQuestionId: string | null;
  dependenceAnswer: string | null;
  minValue: number | null;
  maxValue: number | null;
  points: number | null;
  order: number;
  mediaId: string | null;
  // content of the media: image (base64 data) or link (url)
  image: string | null;
  link: string | null;
  parameter: QuestionParameter;
  answers: Answer[];
}

/**
 * Answer option chosen by a participant (table choice_answer).
 * rating: position for order questions, 1 for chosen options of choice questions.
 */
export interface ChosenAnswer {
  id: string;
  questionId: string;
  title: string;
  isCorrect: boolean;
  order: number;
  parameter: QuestionParameter;
  rating: number | null;
  detailRating: number | null;
}

/**
 * Answer of a participant to a question (table choice_question).
 * Participants only read their own choices, moderators all choices of the task.
 */
export interface Choice {
  id: string;
  questionId: string;
  participantId: string;
  // free answer (text, number, rating, ...)
  value: string | null;
  // title of a long free answer (displayed like the keywords of an idea)
  title: string | null;
  // chosen answer options
  answers: ChosenAnswer[];
  hints: number;
  isCorrect: boolean | null;
  points: number;
  avatar: Avatar | null;
  timestamp: string | null;
}

/**
 * Chosen answer option for saving a choice.
 */
export interface ChoiceAnswerInput {
  id: string;
  rating: number;
  detailRating?: number | null;
}

/**
 * Data for creating / changing a choice (only the given fields are changed, answers replaces the
 * chosen answer options).
 */
export interface ChoiceInput {
  value?: string;
  // empty string removes the title
  title?: string;
  answers?: ChoiceAnswerInput[];
  isCorrect?: boolean | null;
  points?: number;
  hints?: number;
}

/**
 * One bar of a result chart: an answer option (optionally per rating), a free value or a question.
 */
export interface QuestionResult {
  // id of the answer option or question, the value for free answers
  id: string;
  title: string;
  description: string | null;
  order: number;
  // has the question of the result a correct answer
  hasCorrectAnswer: boolean;
  isCorrect: boolean;
  // position of the answer option for order questions
  rating: number;
  ratingSum: number;
  detailRatingSum: number;
  countParticipant: number;
  avatarList: Avatar[];
  timestamp: string | null;
}

export const getQuestionResultStorageFromQuestionType = (
  questionType: QuestionType | null | undefined
): QuestionResultStorage => {
  if (
    questionType === QuestionType.MULTIPLECHOICE ||
    questionType === QuestionType.SINGLECHOICE ||
    questionType === QuestionType.ORDER
  )
    return QuestionResultStorage.ANSWERS;
  return QuestionResultStorage.VALUE;
};

export const getQuestionResultStorage = (
  question: Question | null | undefined
): QuestionResultStorage | null => {
  if (!question) return null;
  return getQuestionResultStorageFromQuestionType(question.questionType);
};

/**
 * Numeric value of a free answer or correct answer (null if it is not a number).
 */
export const parseNumber = (
  value: string | number | null | undefined
): number | null => {
  if (value === null || value === undefined || value === '') return null;
  const result = Number(value);
  return isNaN(result) ? null : result;
};
