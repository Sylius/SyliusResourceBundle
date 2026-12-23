<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Tui;

use App\Subscription\Entity\Subscription;
use App\Subscription\Foundry\Factory\SubscriptionFactory;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\Tui\GridBrowserInterface;
use Sylius\Resource\Symfony\EventDispatcher\GenericEvent;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Tui\Tui;
use Symfony\Component\Workflow\Registry;
use Zenstruck\Foundry\Attribute\ResetDatabase;

/**
 * The resource TUI writes through the operations of the resources, on the widgets of the grid bundle.
 */
#[ResetDatabase]
final class ResourceTuiTest extends KernelTestCase
{
    protected function setUp(): void
    {
        if (!class_exists(Tui::class) || !interface_exists(GridBrowserInterface::class)) {
            self::markTestSkipped('The resource TUI needs symfony/tui and a grid bundle with its widgets.');
        }

        self::bootKernel();
    }

    #[Test]
    public function it_lists_the_resources_with_a_grid_and_their_operations(): void
    {
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription');

        // The labels of the admin, "{application}.ui.{plural name}", translated or read from the key
        self::assertStringContainsString('Board games', $display);
        self::assertStringContainsString('Speakers', $display);
        self::assertStringContainsString('Subscriptions · app.subscription · app_subscription', $display);
        self::assertStringContainsString('marty.mcfly@bttf.com', $display);
        self::assertStringContainsString('c create · e edit · d delete · 1 accept · 2 reject', $display);
    }

    #[Test]
    public function it_creates_a_resource_with_its_form(): void
    {
        $display = $this->display('app.subscription', 'c,delete,emmett.brown@bttf.com,enter');

        self::assertStringContainsString('Subscription saved.', $display);
        self::assertStringContainsString('emmett.brown@bttf.com', $display);
        self::assertNotNull($this->findSubscription('emmett.brown@bttf.com'));
    }

    #[Test]
    public function it_shows_the_errors_of_an_invalid_form(): void
    {
        $display = $this->display('app.subscription', 'c,delete,not an email,enter');

        self::assertStringContainsString('New subscription', $display);
        self::assertStringContainsString('This value is not a valid email address.', $display);
        self::assertNull($this->findSubscription('not an email'));
    }

    #[Test]
    public function it_updates_a_resource_with_its_form(): void
    {
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription', 'e,delete,marty@bttf.com,enter');

        self::assertStringContainsString('Subscription saved.', $display);
        self::assertNotNull($this->findSubscription('marty@bttf.com'));
        self::assertNull($this->findSubscription('marty.mcfly@bttf.com'));
    }

    #[Test]
    public function it_drops_the_values_of_a_cancelled_form(): void
    {
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription', 'e,delete,not an email,enter,escape');

        self::assertStringContainsString('marty.mcfly@bttf.com', $display);
        self::assertNotNull($this->findSubscription('marty.mcfly@bttf.com'));
    }

    #[Test]
    public function it_deletes_a_resource_once_confirmed(): void
    {
        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->create();

        $display = $this->display('app.subscription', 'd');
        self::assertStringContainsString('Delete biff.tannen@bttf.com? y to confirm', $display);
        self::assertNotNull($this->findSubscription('biff.tannen@bttf.com'));

        $display = $this->display('app.subscription', 'd,y');
        self::assertStringContainsString('biff.tannen@bttf.com deleted.', $display);
        self::assertNull($this->findSubscription('biff.tannen@bttf.com'));
    }

    #[Test]
    public function it_shows_the_error_of_a_processor_refusing_to_write(): void
    {
        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->accepted()->create();

        $display = $this->display('app.subscription', 'd,y');

        self::assertStringContainsString('Cannot delete an accepted subscription.', $display);
        self::assertNotNull($this->findSubscription('biff.tannen@bttf.com'));
    }

    #[Test]
    public function it_shows_the_message_of_a_write_stopped_by_an_event(): void
    {
        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->create();
        self::getContainer()->get('event_dispatcher')->addListener('app.subscription.pre_delete', static function (GenericEvent $event): void {
            $event->stop('This subscription is in use.');
        });

        self::assertStringContainsString('This subscription is in use.', $this->display('app.subscription', 'd,y'));
        self::assertNotNull($this->findSubscription('biff.tannen@bttf.com'));
    }

    #[Test]
    public function it_goes_on_after_a_write_that_closed_the_entity_manager(): void
    {
        $failed = false;
        self::getContainer()->get('event_dispatcher')->addListener('app.subscription.pre_create', static function () use (&$failed): void {
            if ($failed) {
                return;
            }

            // As Doctrine does when the database refuses a write
            $failed = true;
            self::getContainer()->get('doctrine')->getManager()->close();

            throw new \RuntimeException('Duplicate entry.');
        });

        $display = $this->display('app.subscription', 'c,delete,emmett.brown@bttf.com,enter');
        self::assertStringContainsString('Duplicate entry.', $display);
        self::assertStringContainsString('emmett.brown@bttf.com', $display);

        $failed = false;
        self::assertStringContainsString('Subscription saved.', $this->display('app.subscription', 'c,delete,emmett.brown@bttf.com,enter,enter'));
        self::assertNotNull($this->findSubscription('emmett.brown@bttf.com'));
    }

    #[Test]
    public function it_applies_a_transition_of_the_state_machine(): void
    {
        if (!class_exists(Registry::class)) {
            self::markTestSkipped('The transitions need a state machine.');
        }

        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription', '1');

        self::assertStringContainsString('marty.mcfly@bttf.com: accept applied.', $display);
        self::assertSame('accepted', $this->findSubscription('marty.mcfly@bttf.com')?->getState());
    }

    #[Test]
    public function it_manages_a_resource_in_a_dto_through_the_providers_and_processors_of_its_operations(): void
    {
        // The grid lists the models, the operations work on the DTO their providers load from the identifier
        $display = $this->display('app.board_game', 'c,Wingspan,enter');
        self::assertStringContainsString('Board game saved.', $display);
        self::assertStringContainsString('Wingspan', $display);

        $display = $this->display('app.board_game', 'e,space,2,enter');
        self::assertStringContainsString('Board game saved.', $display);
        self::assertStringContainsString('Wingspan 2', $display);

        $display = $this->display('app.board_game', 'd,y');
        self::assertStringContainsString('Wingspan 2 deleted.', $display);
        self::assertStringContainsString('No results.', $display);
    }

    #[Test]
    public function it_manages_a_resource_with_a_grid_named_by_its_class(): void
    {
        $display = $this->display('app.speaker', 'c,Emmett,down,Brown,enter');

        self::assertStringContainsString('Speakers · app.speaker · App\Conference\Grid\SpeakerGrid', $display);
        self::assertStringContainsString('Speaker saved.', $display);
        self::assertStringContainsString('Emmett Brown', $display);
    }

    #[Test]
    public function it_tells_a_transition_the_state_machine_cannot_apply(): void
    {
        if (!class_exists(Registry::class)) {
            self::markTestSkipped('The transitions need a state machine.');
        }

        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->accepted()->create();

        $display = $this->display('app.subscription', '2');

        self::assertStringContainsString('The "reject" transition cannot be applied.', $display);
        self::assertSame('accepted', $this->findSubscription('biff.tannen@bttf.com')?->getState());
    }

    #[Test]
    public function it_deletes_the_rows_ticked_through_the_bulk_delete(): void
    {
        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->create();
        SubscriptionFactory::new()->withEmail('doc.brown@bttf.com')->create();
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription', 'space,space');
        self::assertStringContainsString('2 selected', $display);
        self::assertStringContainsString('d delete 2 · 1 accept 2', $display);

        $display = $this->display('app.subscription', 'space,space,d');
        self::assertStringContainsString('Delete 2 subscriptions? y to confirm', $display);

        $display = $this->display('app.subscription', 'space,space,d,y');
        self::assertStringContainsString('2 subscriptions deleted.', $display);
        self::assertNull($this->findSubscription('biff.tannen@bttf.com'));
        self::assertNull($this->findSubscription('doc.brown@bttf.com'));
        self::assertNotNull($this->findSubscription('marty.mcfly@bttf.com'));
    }

    #[Test]
    public function it_applies_a_bulk_transition_to_the_rows_it_can(): void
    {
        if (!class_exists(Registry::class)) {
            self::markTestSkipped('The transitions need a state machine.');
        }

        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->accepted()->create();
        SubscriptionFactory::new()->withEmail('doc.brown@bttf.com')->create();

        $display = $this->display('app.subscription', 'space,space,1');

        self::assertStringContainsString('accept applied to 1 of the 2 subscriptions selected.', $display);
        self::assertSame('accepted', $this->findSubscription('doc.brown@bttf.com')?->getState());
    }

    #[Test]
    public function it_unticks_the_rows_with_escape(): void
    {
        SubscriptionFactory::new()->withEmail('biff.tannen@bttf.com')->create();

        $display = $this->display('app.subscription', 'space,escape');

        self::assertStringNotContainsString('selected', $display);
        self::assertStringContainsString('c create · e edit · d delete', $display);
    }

    #[Test]
    public function it_shows_the_object_of_a_row(): void
    {
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription', 'enter');

        self::assertStringContainsString(Subscription::class, $display);
        self::assertStringContainsString('previous / next', $display);
    }

    #[Test]
    public function it_scrolls_the_object_of_a_row_that_does_not_fit(): void
    {
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        self::assertStringContainsString('↕ lines 1–', $this->display('app.subscription', 'enter', '140x8'));

        $display = $this->display('app.subscription', 'enter,page_down', '140x8');
        self::assertStringContainsString('↕ lines ', $display);
        self::assertStringNotContainsString('↕ lines 1–', $display);
    }

    #[Test]
    public function it_shows_the_focused_part_alone_in_a_narrow_terminal(): void
    {
        SubscriptionFactory::new()->withEmail('marty.mcfly@bttf.com')->create();

        $display = $this->display('app.subscription', '', '30x20');
        self::assertStringContainsString('marty', $display);
        self::assertStringNotContainsString('Resources', $display);

        $display = $this->display('app.subscription', 'tab', '30x20');
        self::assertStringContainsString('Resources', $display);
        self::assertStringNotContainsString('marty', $display);
    }

    #[Test]
    public function it_writes_the_screen_to_a_file(): void
    {
        $file = sys_get_temp_dir() . '/sylius_resource_tui_' . bin2hex(random_bytes(4)) . '.html';

        try {
            $this->tester()->execute(['resource' => 'app.subscription', '--snapshot' => $file]);

            self::assertStringContainsString('Subscriptions', (string) file_get_contents($file));
        } finally {
            @unlink($file);
        }
    }

    #[Test]
    public function it_needs_an_interactive_terminal_without_a_snapshot(): void
    {
        $tester = $this->tester();

        self::assertSame(Command::FAILURE, $tester->execute([], ['interactive' => false]));
        self::assertStringContainsString('needs an interactive terminal', $tester->getDisplay());
    }

    #[Test]
    public function it_refuses_a_resource_without_a_grid(): void
    {
        $tester = $this->tester();
        $tester->execute(['resource' => 'app.unknown', '--snapshot' => null]);

        self::assertStringContainsString('The resource "app.unknown" has no index on a grid.', $tester->getDisplay());
    }

    private function display(string $resource, string $keys = '', string $size = '140x20'): string
    {
        $tester = $this->tester();
        $tester->execute(['resource' => $resource, '--snapshot' => null, '--size' => $size, '--keys' => $keys]);

        return $tester->getDisplay();
    }

    private function tester(): CommandTester
    {
        return new CommandTester((new Application(self::$kernel ?? self::bootKernel()))->find('sylius:resource:tui'));
    }

    private function findSubscription(string $email): ?Subscription
    {
        self::getContainer()->get('doctrine')->getManager()->clear();

        return self::getContainer()->get('doctrine')->getRepository(Subscription::class)->findOneBy(['email' => $email]);
    }
}
