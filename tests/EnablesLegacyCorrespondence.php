<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\Env;

trait EnablesLegacyCorrespondence
{
    public function createApplication(): Application
    {
        $environment = Env::getRepository();
        $key = 'LEGACY_CORRESPONDENCE_ENABLED';
        $previous = $environment->get($key);
        $environment->clear($key);
        $environment->set($key, 'true');

        try {
            return parent::createApplication();
        } finally {
            $environment->clear($key);

            if ($previous !== null) {
                $environment->set($key, $previous);
            }
        }
    }
}
