<?php

namespace App\Support;

use Livewire\Mechanisms\HandleRequests\HandleRequests;

class SubdirectoryAwareHandleRequests extends HandleRequests
{
    public function getUpdateUri()
    {
        $uri = parent::getUpdateUri();
        $basePath = rtrim((string) request()->getBasePath(), '/');

        if ($basePath !== '' && ! str_starts_with($uri, $basePath . '/')) {
            return $basePath . $uri;
        }

        return $uri;
    }
}
