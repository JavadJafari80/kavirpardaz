<?php

namespace Packages\Education\Services;

use Packages\Education\Contracts\Sellable;
use Packages\Education\Models\Bundle;
use Packages\Education\Models\Chapter;
use Packages\Education\Models\Course;
use Packages\Education\Models\Module;
use Packages\Education\Models\Video;

class EducationCatalog
{
    public function find(string $type, int $id): ?Sellable
    {
        $model = match ($type) {
            'video' => Video::query()->find($id),
            'chapter' => Chapter::query()->find($id),
            'module' => Module::query()->find($id),
            'course' => Course::query()->find($id),
            'bundle' => Bundle::query()->find($id),
            default => null,
        };

        return $model instanceof Sellable ? $model : null;
    }
}
