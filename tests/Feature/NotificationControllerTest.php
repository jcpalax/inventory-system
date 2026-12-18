<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SystemActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_shows_saved_notifications_and_unread_count(): void
    {
        $user = User::factory()->create();
        $user->notify(new SystemActivityNotification(
            'Equipment updated',
            'Laptop (ICT-001) was updated.',
            route('equipment.index', [], false),
        ));

        $response = $this->actingAs($user)->get(route('notifications.index'));

        $response->assertOk();
        $response->assertSeeText('Equipment updated');
        $response->assertSeeText('Laptop (ICT-001) was updated.');
        $response->assertSee('class="notification-count"', false);
        $response->assertSeeText('Unread');
        $response->assertSeeText('Select all unread');
        $response->assertSeeText('Mark selected as read');
        $response->assertSee('name="notifications[]"', false);
        $response->assertSee('form="mark-selected-notifications"', false);
        $response->assertSeeText('Delete');
        $response->assertSee(route('notifications.destroy', $user->notifications()->firstOrFail()->id), false);
        $response->assertSee('data-confirm-message="Delete this notification? This action cannot be undone."', false);
    }

    public function test_opening_a_notification_marks_it_read_and_only_allows_its_owner(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $owner->notify(new SystemActivityNotification('Equipment updated', 'Laptop updated.', '/equipment'));
        $notification = $owner->notifications()->firstOrFail();

        $forbiddenResponse = $this->actingAs($otherUser)
            ->post(route('notifications.open', $notification->id));

        $forbiddenResponse->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);

        $response = $this->actingAs($owner)
            ->post(route('notifications.open', $notification->id));

        $response->assertRedirect('/equipment');
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_external_notification_urls_are_rejected_without_marking_them_read(): void
    {
        $user = User::factory()->create();
        $user->notify(new SystemActivityNotification('Invalid URL', 'Do not redirect externally.', 'https://example.com'));
        $notification = $user->notifications()->firstOrFail();

        $response = $this->actingAs($user)
            ->post(route('notifications.open', $notification->id));

        $response->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read_updates_only_the_current_users_unread_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->notify(new SystemActivityNotification('Equipment added', 'New laptop.', '/equipment'));
        $otherUser->notify(new SystemActivityNotification('Equipment added', 'New printer.', '/equipment'));

        $response = $this->actingAs($user)->post(route('notifications.read-all'));

        $response->assertRedirect(route('notifications.index'));
        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $otherUser->unreadNotifications()->count());
    }

    public function test_marking_selected_notifications_as_read_updates_only_the_selected_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->notify(new SystemActivityNotification('Selected notification', 'Mark this one read.', '/equipment'));
        $user->notify(new SystemActivityNotification('Unselected notification', 'Keep this one unread.', '/equipment'));
        $otherUser->notify(new SystemActivityNotification('Other user notification', 'Keep this one unread.', '/equipment'));
        $selectedNotification = $user->notifications()->where('data->title', 'Selected notification')->firstOrFail();
        $unselectedNotification = $user->notifications()->where('data->title', 'Unselected notification')->firstOrFail();
        $otherUsersNotification = $otherUser->notifications()->firstOrFail();

        $response = $this->actingAs($user)->post(route('notifications.read-selected'), [
            'notifications' => [$selectedNotification->id],
        ]);

        $response->assertRedirect(route('notifications.index'));
        $response->assertSessionHas('success', 'Selected notifications marked as read.');
        $this->assertNotNull($selectedNotification->fresh()->read_at);
        $this->assertNull($unselectedNotification->fresh()->read_at);
        $this->assertNull($otherUsersNotification->fresh()->read_at);

        $inbox = $this->get(route('notifications.index'));
        $inbox->assertOk();
        $inbox->assertSeeText('Selected notifications marked as read.');
    }

    public function test_selected_notifications_must_belong_to_the_current_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherUser->notify(new SystemActivityNotification('Private notification', 'Do not mark this read.', '/equipment'));
        $notification = $otherUser->notifications()->firstOrFail();

        $response = $this->actingAs($user)->post(route('notifications.read-selected'), [
            'notifications' => [$notification->id],
        ]);

        $response->assertNotFound();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_marking_selected_notifications_as_read_requires_a_selection(): void
    {
        $user = User::factory()->create();
        $user->notify(new SystemActivityNotification('Unread notification', 'Keep this one unread.', '/equipment'));
        $notification = $user->notifications()->firstOrFail();

        $response = $this->actingAs($user)->post(route('notifications.read-selected'));

        $response->assertSessionHasErrors('notifications');
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_deleting_a_notification_removes_only_the_current_users_notification(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $user->notify(new SystemActivityNotification('Delete this notification', 'Owned by this user.', '/equipment'));
        $otherUser->notify(new SystemActivityNotification('Keep this notification', 'Owned by another user.', '/equipment'));
        $notification = $user->notifications()->firstOrFail();
        $otherUsersNotification = $otherUser->notifications()->firstOrFail();

        $response = $this->actingAs($user)->delete(route('notifications.destroy', $notification->id));

        $response->assertRedirect(route('notifications.index'));
        $response->assertSessionHas('success', 'Notification deleted.');
        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
        $this->assertDatabaseHas('notifications', ['id' => $otherUsersNotification->id]);

        $inbox = $this->get(route('notifications.index'));
        $inbox->assertOk();
        $inbox->assertSeeText('Notification deleted.');
        $inbox->assertDontSeeText('Delete this notification');

        $forbiddenResponse = $this->delete(route('notifications.destroy', $otherUsersNotification->id));

        $forbiddenResponse->assertNotFound();
        $this->assertDatabaseHas('notifications', ['id' => $otherUsersNotification->id]);
    }

    public function test_notification_inbox_requires_authentication(): void
    {
        $response = $this->get(route('notifications.index'));

        $response->assertRedirect(route('login'));
    }
}
