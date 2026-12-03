<?php

namespace App\Domain\IdeaTag\Type;

/**
 * Possible level types.
 *
 * @OA\Schema(
 *   description="possible level types",
 *   type="string",
 *   enum={"EMOCI", "HASHTAG"},
 *   example="EMOCI"
 * )
 */
class IdeaTagType
{
    public const EMOJI = "emoji";
    public const HASHTAG = "hashtag";
}
