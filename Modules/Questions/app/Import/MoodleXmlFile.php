<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use DOMElement;
use Generator;
use LibXMLError;
use Modules\Questions\Enums\ImportFailure;
use XMLReader;

/**
 * Reads a Moodle XML file one question at a time, so that a large file needs little memory.
 *
 * Entities and document types are what attacks on XML readers are made of. Moodle never writes them, so a file with
 * one is refused before its contents are read.
 */
final readonly class MoodleXmlFile
{
    public function __construct(private MoodleXmlQuestion $question) {}

    /**
     * @param  string  $path  a file in UTF-8, whatever its first line says
     * @return Generator<int, SourceCategory|SourceQuestion>
     *
     * @throws UnreadableFile
     */
    public function read(string $path): Generator
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $this->checkStart($path);

            // Embedded videos are longer than the parser allows by default. This also lifts its limits on entities,
            // which is safe only because the check above found none.
            $reader = $this->open($path, LIBXML_PARSEHUGE);
            $hasMore = $reader->read();

            while ($hasMore) {
                if ($reader->nodeType !== XMLReader::ELEMENT || $reader->depth !== 1 || $reader->name !== 'question') {
                    $hasMore = $reader->read();

                    continue;
                }

                // PHP adds a warning of its own when the question is broken. checkErrors() says it better.
                $element = @$reader->expand();

                if ($element instanceof DOMElement) {
                    yield $this->question->read(new XmlElement($element));
                }

                $hasMore = $reader->next();
            }

            $this->checkErrors();
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * Reads up to the first element, with all limits of the parser in place.
     */
    private function checkStart(string $path): void
    {
        $reader = $this->open($path);

        while ($reader->read()) {
            throw_if($reader->nodeType === XMLReader::DOC_TYPE, UnreadableFile::class, ImportFailure::UnsafeXml);

            if ($reader->nodeType === XMLReader::ELEMENT) {
                throw_if($reader->name !== 'quiz', UnreadableFile::class, ImportFailure::NotQuestions);

                return;
            }
        }

        $this->checkErrors();
    }

    private function open(string $path, int $flags = 0): XMLReader
    {
        $reader = XMLReader::open($path, 'UTF-8', LIBXML_NONET | $flags);

        return $reader instanceof XMLReader ? $reader : throw new UnreadableFile(ImportFailure::InvalidXml);
    }

    private function checkErrors(): void
    {
        $error = array_find(libxml_get_errors(), fn (LibXMLError $error): bool => $error->level >= LIBXML_ERR_ERROR);

        if ($error instanceof LibXMLError) {
            throw new UnreadableFile(ImportFailure::InvalidXml, (string) $error->line);
        }
    }
}
