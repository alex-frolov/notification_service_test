<?php

namespace Tests\Unit\Models;

use App\Models\Notification;
use App\Models\Recipient;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class RecipientTest extends TestCase
{
    public function test_fillable_attributes(): void
    {
        $recipient = new Recipient;

        $this->assertSame([
            'name',
            'email',
            'phone',
        ], $recipient->getFillable());
    }

    public function test_notifications_relation(): void
    {
        $recipient = new Recipient;

        $relation = $recipient->notifications();

        $this->assertInstanceOf(HasMany::class, $relation);
        $this->assertInstanceOf(Notification::class, $relation->getRelated());
    }
}
