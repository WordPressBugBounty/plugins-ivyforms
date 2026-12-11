<?php

namespace IvyForms\Controllers\Slack;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Controllers\Controller;
use IvyForms\Services\Slack\SlackChannelDirectory;
use IvyForms\Services\Slack\SlackOAuthService;
use IvyForms\Services\Translations\BackendStrings;
use WP_REST_Request;
use WP_REST_Response;

class SlackChannelsController extends Controller
{
    private SlackOAuthService $slackOAuthService;
    private SlackChannelDirectory $channelDirectory;

    public function __construct(SlackOAuthService $slackOAuthService, SlackChannelDirectory $channelDirectory)
    {
        $this->slackOAuthService = $slackOAuthService;
        $this->channelDirectory = $channelDirectory;
    }

    protected function handle(WP_REST_Request $data): WP_REST_Response
    {
        Sanitizer::verifyNonce($data->get_header('X-WP-Nonce'));

        if (!$this->slackOAuthService->isConnected()) {
            throw new InvalidArgumentException(BackendStrings::getSlackStrings()['slack_not_connected']);
        }

        $directory = filter_var($data->get_param('refresh'), FILTER_VALIDATE_BOOLEAN)
            ? $this->channelDirectory->refreshForCurrentUser()
            : $this->channelDirectory->getForCurrentUser();

        return new WP_REST_Response(
            [
                'channels'              => $directory['channels'] ?? [],
                'privateChannelsNotice' => $directory['privateChannelsNotice'] ?? '',
            ],
            200
        );
    }
}
