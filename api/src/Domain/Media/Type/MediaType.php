<?php

namespace App\Domain\Media\Type;

/**
 * Possible media types.
 *
 * @OA\Schema(
 *   description="possible media types",
 *   type="string",
 *   enum={"IMAGE", "VIDEO"},
 *   example="IMAGE"
 * )
 */
class MediaType
{
    public const IMAGE = "image";
    public const VIDEO = "video";
}
