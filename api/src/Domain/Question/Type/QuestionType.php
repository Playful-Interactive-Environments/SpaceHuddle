<?php

namespace App\Domain\Question\Type;

/**
 * Possible question types.
 *
 * @OA\Schema(
 *   description="possible question types",
 *   type="string",
 *   enum={"MULTIPLECHOICE", "SINGLECHOICE", "RATING", "ORDER", "SLIDER", "NUMBER", "TEXT", "IMAGE", "INFO"},
 *   example="MULTIPLECHOICE"
 * )
 */
class QuestionType
{
    public const MULTIPLECHOICE = "multiplechoice";
    public const SINGLECHOICE = "singlechoice";
    public const RATING = "rating";
    public const ORDER = "order";
    public const SLIDER = "slider";
    public const NUMBER = "number";
    public const TEXT = "text";
    public const IMAGE = "image";
    public const INFO = "info";
}
