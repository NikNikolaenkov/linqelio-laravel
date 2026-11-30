<?php

declare(strict_types=1);

namespace Linqelio\Laravel\Data\Chats;

use Linqelio\Laravel\Data\Enums\ChatRosterHiddenReason;
use Linqelio\Laravel\Data\Read;

/**
 * Who is in a managed Telegram chat, owner and admins first.
 *
 * `complete` is false when Telegram does not show the account the member list:
 * `members` is then empty and `hiddenReason` says why.
 */
final readonly class ChatMemberRoster
{
    /**
     * @param  array<int, ChatRosterMember>  $members
     */
    public function __construct(
        public string $channelId,
        public string $chatId,
        public string $title,
        public bool $complete,
        public ?ChatRosterHiddenReason $hiddenReason = null,
        public array $members = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $reason = Read::stringOrNull($data, 'hiddenReason');

        return new self(
            channelId: Read::string($data, 'channelId'),
            chatId: Read::string($data, 'chatId'),
            title: Read::string($data, 'title'),
            complete: Read::bool($data, 'complete'),
            hiddenReason: $reason === null ? null : ChatRosterHiddenReason::tryFrom($reason),
            members: array_map(ChatRosterMember::fromArray(...), Read::objects($data, 'items')),
        );
    }
}
