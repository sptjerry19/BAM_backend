<?php

namespace App\Services\ContentStudio\Video;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** A temporary folder that is removed whatever happens inside. */
final class WorkDirectory
{
    /**
     * @template T
     *
     * @param  Closure(string): T  $work
     * @return T
     */
    public static function with(Closure $work): mixed
    {
        $directory = sys_get_temp_dir().'/content-studio-video-'.Str::uuid();
        File::makeDirectory($directory, 0775, true);

        try {
            return $work($directory);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
