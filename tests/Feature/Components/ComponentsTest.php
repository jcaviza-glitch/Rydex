<?php

declare(strict_types=1);

namespace Tests\Feature\Components;

use Tests\TestCase;

class ComponentsTest extends TestCase
{
    public function test_money_component_formats_pesos(): void
    {
        $this->blade('<x-money :amount="1250" />')
            ->assertSee('₱1,250.00')
            ->assertSee('num', false);
    }

    public function test_input_field_wires_label_hint_and_error(): void
    {
        $view = $this->withViewErrors(['email' => 'Enter a valid email address.'])
            ->blade('<x-field.input name="email" label="Email" hint="We never share it." />');

        $view->assertSee('for="email"', false)
            ->assertSee('id="email"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('aria-describedby="email-hint email-error"', false)
            ->assertSee('We never share it.')
            ->assertSee('Enter a valid email address.');
    }

    public function test_input_field_without_error_is_not_marked_invalid(): void
    {
        $this->blade('<x-field.input name="plate" label="Plate number" value="ABC 1234" />')
            ->assertSee('value="ABC 1234"', false)
            ->assertDontSee('aria-invalid', false);
    }

    public function test_select_field_marks_the_current_option(): void
    {
        $this->blade(
            '<x-field.select name="role" label="Role" :options="[\'admin\' => \'Admin\', \'staff\' => \'Staff\']" value="staff" />'
        )
            ->assertSee('value="staff" selected', false)
            ->assertDontSee('value="admin" selected', false);
    }

    public function test_textarea_field_renders_its_value(): void
    {
        $this->blade('<x-field.textarea name="notes" label="Notes" value="Scratch on left mirror" />')
            ->assertSee('<textarea', false)
            ->assertSee('Scratch on left mirror');
    }

    public function test_badge_always_carries_a_text_label(): void
    {
        $this->blade('<x-badge tone="green">Available</x-badge>')
            ->assertSee('Available');
    }

    public function test_button_renders_a_link_when_given_href(): void
    {
        $this->blade('<x-button href="/admin">Open</x-button>')
            ->assertSee('href="/admin"', false)
            ->assertSee('Open');

        $this->blade('<x-button>Save changes</x-button>')
            ->assertSee('type="submit"', false);
    }

    public function test_page_header_shows_title_and_description(): void
    {
        $this->blade('<x-page-header title="Fleet" description="Every bike in the shop." />')
            ->assertSee('<h1', false)
            ->assertSee('Fleet')
            ->assertSee('Every bike in the shop.');
    }

    public function test_stat_tile_shows_label_and_value(): void
    {
        $this->blade('<x-stat-tile label="On rent" value="7" />')
            ->assertSee('On rent')
            ->assertSee('7');
    }

    public function test_empty_state_shows_title_and_message(): void
    {
        $this->blade('<x-empty-state title="No reservations yet">New bookings will show here.</x-empty-state>')
            ->assertSee('No reservations yet')
            ->assertSee('New bookings will show here.');
    }

    public function test_confirm_dialog_posts_with_the_given_method(): void
    {
        $this->blade(
            '<x-confirm-dialog action="/admin/thing" method="DELETE" title="Delete this?" confirm="Delete">'
            // Blade directives need whitespace after them, so the slot closes on its own line.
            ."<x-slot:trigger><x-button variant=\"danger\">Delete</x-button></x-slot>\n"
            .'This cannot be undone.'
            .'</x-confirm-dialog>'
        )
            ->assertSee('showModal()', false)
            ->assertDontSee('@endslot', false)
            ->assertSee('<dialog', false)
            ->assertSee('action="/admin/thing"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('Delete this?')
            ->assertSee('This cannot be undone.');
    }

    public function test_flash_shows_session_messages(): void
    {
        session()->flash('success', 'Reservation confirmed.');
        session()->flash('error', 'That bike is already booked.');

        $this->blade('<x-flash />')
            ->assertSee('Reservation confirmed.')
            ->assertSee('That bike is already booked.')
            ->assertSee('role="alert"', false);
    }

    public function test_table_renders_head_and_rows(): void
    {
        $this->blade('<x-table><x-slot:head><th>Plate</th></x-slot><tr><td>ABC 1234</td></tr></x-table>')
            ->assertSee('<table', false)
            ->assertSee('Plate')
            ->assertSee('ABC 1234');
    }

    public function test_card_renders_title_and_body(): void
    {
        $this->blade('<x-card title="Customer">Juan dela Cruz</x-card>')
            ->assertSee('Customer')
            ->assertSee('Juan dela Cruz');
    }
}
