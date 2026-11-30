<?php

declare(strict_types=1);

namespace Linqelio\Laravel\Data\Enums;

/**
 * A person's role in a managed Telegram chat, as `chats()->members()` lists it.
 */
enum ChatRosterRole: string
{
    /** Created the chat. */
    case Owner = 'owner';

    /** One of the chat's admins. */
    case Admin = 'admin';

    /** Everyone else. */
    case Member = 'member';
}
