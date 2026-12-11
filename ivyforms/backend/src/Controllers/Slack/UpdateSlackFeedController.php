<?php

namespace IvyForms\Controllers\Slack;

use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Common\Sanitizer\Slack\SlackRequestSanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Slack\SlackFeedChannelAccess;
use IvyForms\Services\Slack\SlackFeedService;
use WP_REST_Request;
use WP_REST_Response;

class UpdateSlackFeedController extends Controller
{
    private SlackFeedService $feedService;
    private SlackFeedChannelAccess $channelAccess;

    public function __construct(SlackFeedService $feedService, SlackFeedChannelAccess $channelAccess)
    {
        $this->feedService = $feedService;
        $this->channelAccess = $channelAccess;
    }

    protected function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        $feedId = SlackRequestSanitizer::sanitizeFeedId($data->get_param('id'));
        $feed = $this->feedService->update(
            $feedId,
            SlackRequestSanitizer::sanitizeFeedParams(
                $data->get_params(),
                $this->feedService->getMaxChannelsPerFeed()
            )
        );

        return new WP_REST_Response(
            [
                'feed' => $this->channelAccess->redactFeed($feed->toArray()),
            ],
            200
        );
    }
}
