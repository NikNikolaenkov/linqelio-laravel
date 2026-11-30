<?php

declare(strict_types=1);

namespace Linqelio\Laravel\Data\Chats;

use Linqelio\Laravel\Data\Enums\ChatRosterRole;
use Linqelio\Laravel\Data\Read;

/**
 * One member of a managed Telegram chat.
 *
 * `phone` is set only when Telegram discloses it to the account; `contactId`
 * only when the person is a contact of the cabinet. `role` is null only for a
 * value newer than this package.
 */
final readonly class ChatRosterMember
{
    public function __construct(
        public string $providerId,
        public ?ChatRosterRole $role = null,
        public bool $bot = false,
        public ?string $name = null,
        public ?string $username = null,
        public ?string $phone = null,
        public ?string $contactId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            providerId: Read::string($data, 'providerId'),
            role: ChatRosterRole::tryFrom(Read::string($data, 'role')),
            bot: Read::bool($data, 'bot'),
            name: Read::stringOrNull($data, 'name'),
            username: Read::stringOrNull($data, 'username'),
            phone: Read::stringOrNull($data, 'phone'),
            contactId: Read::stringOrNull($data, 'contactId'),
        );
    }
}
