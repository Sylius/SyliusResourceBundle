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

namespace Sylius\Resource\Tests\Symfony\Maker;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Resource\Symfony\Maker\ClassSourceEditor;

final class ClassSourceEditorTest extends TestCase
{
    #[Test]
    public function it_adds_code_without_reformatting_the_rest_of_the_file(): void
    {
        $editor = new ClassSourceEditor(<<<'PHP'
            <?php

            namespace App\Entity;

            use App\Repository\BookRepository;
            use Doctrine\ORM\Mapping as ORM;

            /** A book. */
            #[ORM\Entity(repositoryClass: BookRepository::class)]
            class Book extends Product implements \Stringable
            {
                private   $title = array( 'a' ); // keep me
            }

            PHP, 'App\Entity\Book');

        $editor->addAttribute($editor->import('Sylius\AsResource') . "(\n    form: " . $editor->import('App\Form\BookType') . "::class,\n)");
        $editor->addInterface('Sylius\ResourceInterface');
        $editor->addTrait('Sylius\ResourceTrait');

        $this->assertSame(<<<'PHP'
            <?php

            namespace App\Entity;

            use App\Form\BookType;
            use App\Repository\BookRepository;
            use Doctrine\ORM\Mapping as ORM;
            use Sylius\AsResource;
            use Sylius\ResourceInterface;
            use Sylius\ResourceTrait;

            /** A book. */
            #[ORM\Entity(repositoryClass: BookRepository::class)]
            #[AsResource(
                form: BookType::class,
            )]
            class Book extends Product implements \Stringable, ResourceInterface
            {
                use ResourceTrait;

                private   $title = array( 'a' ); // keep me
            }

            PHP, $editor->getSourceCode());
    }

    #[Test]
    public function it_edits_a_class_without_import_nor_attribute(): void
    {
        $editor = new ClassSourceEditor("<?php\n\nnamespace App;\n\n/** A book. */\nfinal class Book\n{\n}\n", 'App\Book');
        $editor->addAttribute($editor->import('Sylius\AsResource'));
        $editor->addInterface('Sylius\ResourceInterface');
        $editor->addTrait('Sylius\ResourceTrait');

        $this->assertSame(
            "<?php\n\nnamespace App;\n\nuse Sylius\\AsResource;\nuse Sylius\\ResourceInterface;\nuse Sylius\\ResourceTrait;\n\n/** A book. */\n#[AsResource]\nfinal class Book implements ResourceInterface\n{\n    use ResourceTrait;\n}\n",
            $editor->getSourceCode(),
        );
    }

    #[Test]
    public function it_adds_a_trait_next_to_the_existing_ones(): void
    {
        $editor = new ClassSourceEditor("<?php\n\nnamespace App;\n\nclass Book\n{\n    use OtherTrait;\n}\n", 'App\Book');
        $editor->addTrait('App\BookTrait');

        $this->assertSame("<?php\n\nnamespace App;\n\nclass Book\n{\n    use BookTrait;\n    use OtherTrait;\n}\n", $editor->getSourceCode());
    }

    #[Test]
    public function it_keeps_windows_line_endings(): void
    {
        $editor = new ClassSourceEditor("<?php\r\n\r\nnamespace App;\r\n\r\nclass Book\r\n{\r\n}\r\n", 'App\Book');
        $editor->addAttribute($editor->import('Sylius\AsResource'));

        $this->assertSame("<?php\r\n\r\nnamespace App;\r\n\r\nuse Sylius\\AsResource;\r\n\r\n#[AsResource]\r\nclass Book\r\n{\r\n}\r\n", $editor->getSourceCode());
    }

    #[Test]
    public function it_only_imports_classes_when_their_short_name_is_available(): void
    {
        $editor = new ClassSourceEditor(<<<'PHP'
            <?php

            namespace App\Entity;

            use Doctrine\ORM\Mapping\Index;
            use Sylius\Metadata\Create as CreateOperation;
            use Sylius\Metadata\{Update, Delete as DeleteOperation};

            #[Index]
            class Show
            {
                private ?BulkDelete $bulkDelete = null;
            }
            PHP, 'App\Entity\Show');

        // Imported by the file
        $this->assertSame('CreateOperation', $editor->import('Sylius\Metadata\Create'));
        $this->assertSame('Update', $editor->import('Sylius\Metadata\Update'));
        $this->assertSame('DeleteOperation', $editor->import('Sylius\Metadata\Delete'));
        // In the namespace of the file
        $this->assertSame('Show', $editor->import('App\Entity\Show'));
        // The short name is another import, the class itself, or a class of its namespace
        $this->assertSame('\Sylius\Metadata\Index', $editor->import('Sylius\Metadata\Index'));
        $this->assertSame('\Sylius\Metadata\Show', $editor->import('Sylius\Metadata\Show'));
        $this->assertSame('\Sylius\Metadata\BulkDelete', $editor->import('Sylius\Metadata\BulkDelete'));
        $this->assertSame('\App\Entity\Index', $editor->import('App\Entity\Index'));
    }

    #[Test]
    public function it_does_not_change_the_meaning_of_the_names_of_the_file(): void
    {
        $editor = new ClassSourceEditor(<<<'PHP'
            <?php

            namespace App\Entity;

            /** Update the theater, then Create its shows. */
            class Theater
            {
                /** @var Collection<int, Show> */
                private $shows;
            }

            class Box
            {
                public function sell(Index $index): void
                {
                }
            }

            interface Delete
            {
            }
            PHP, 'App\Entity\Theater');

        $this->assertSame('\Sylius\Show', $editor->import('Sylius\Show'));
        $this->assertSame('\Sylius\Index', $editor->import('Sylius\Index'));
        $this->assertSame('\Sylius\Box', $editor->import('Sylius\Box'));
        $this->assertSame('\Sylius\Delete', $editor->import('Sylius\Delete'));
        // Plain text is ignored
        $this->assertSame('Update', $editor->import('Sylius\Update'));
        $this->assertSame('Create', $editor->import('Sylius\Create'));
    }

    #[Test]
    public function it_adds_a_trait_after_a_comment_with_a_brace(): void
    {
        $editor = new ClassSourceEditor("<?php\n\nnamespace App;\n\nclass Book // {\n{\n}\n", 'App\Book');
        $editor->addTrait('App\BookTrait');

        $this->assertSame("<?php\n\nnamespace App;\n\nclass Book // {\n{\n    use BookTrait;\n}\n", $editor->getSourceCode());
    }

    #[Test]
    public function it_edits_the_given_class_when_the_file_has_several_ones(): void
    {
        $editor = new ClassSourceEditor("<?php\n\nnamespace App;\n\nclass Author\n{\n}\n\nclass Book\n{\n}\n", 'App\Book');
        $editor->addAttribute('Foo');

        $this->assertSame("<?php\n\nnamespace App;\n\nclass Author\n{\n}\n\n#[Foo]\nclass Book\n{\n}\n", $editor->getSourceCode());
    }

    #[Test]
    public function it_does_not_support_a_file_without_namespace(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ClassSourceEditor('<?php class Book {}', 'Book');
    }

    #[Test]
    public function it_needs_the_class_to_be_in_the_file(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ClassSourceEditor('<?php namespace App; class Book {}', 'App\Author');
    }
}
