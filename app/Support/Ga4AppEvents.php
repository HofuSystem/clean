<?php

namespace App\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class Ga4AppEvents
{
    public static function send(array $stream, string $event, array $payload, int $timestamp, bool $validate = false): Response
    {
        $parameters = $payload;
        unset($parameters['event_name'], $parameters['app_instance_id'], $parameters['user_id'], $parameters['platform'],
            $parameters['developer_identity'], $parameters['branch_first'], $parameters['branch_latest']);
        $request = [
            'app_instance_id' => $payload['app_instance_id'],
            'timestamp_micros' => $timestamp * 1_000_000,
            'events' => [['name' => $event, 'params' => $parameters]],
        ];
        if (!empty($payload['user_id'])) {
            $request['user_id'] = (string) $payload['user_id'];
        }
        if ($validate) {
            $request['validation_behavior'] = 'ENFORCE_RECOMMENDATIONS';
        }

        return Http::acceptJson()->asJson()->timeout(10)->withOptions(['query' => [
            'firebase_app_id' => $stream['firebase_app_id'], 'api_secret' => $stream['api_secret'],
        ]])->post('https://www.google-analytics.com'.($validate ? '/debug' : '').'/mp/collect', $request);
    }
}
