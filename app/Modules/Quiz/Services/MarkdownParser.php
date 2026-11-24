<?php

declare(strict_types=1);

namespace App\Modules\Quiz\Services;

use InvalidArgumentException;
use Symfony\Component\Yaml\Yaml;

class MarkdownParser
{
    /**
     * @return array{
     *     frontmatter: array<mixed>,
     *     sections: list<array{id: string, heading: string, level: int, content: string}>,
     *     clean_text: string
     * }
     */
    public function parse(string $markdown): array
    {
        [$frontmatter, $body] = $this->extractFrontmatter($markdown);
        $cleanText = $this->normalizeBody($body);

        return [
            'frontmatter' => $frontmatter,
            'sections' => $this->extractSections($cleanText),
            'clean_text' => $cleanText,
        ];
    }

    /**
     * @return array{array<mixed>, string}
     */
    private function extractFrontmatter(string $markdown): array
    {
        $markdown = preg_replace('/^\xEF\xBB\xBF/', '', $markdown) ?? $markdown;
        $lines = preg_split('/\r\n|\n|\r/', $markdown);

        if ($lines === false || ($lines[0] ?? null) !== '---') {
            return [[], $markdown];
        }

        $closingLine = null;

        for ($lineNumber = 1, $lineCount = count($lines); $lineNumber < $lineCount; $lineNumber++) {
            if (in_array($lines[$lineNumber], ['---', '...'], true)) {
                $closingLine = $lineNumber;

                break;
            }
        }

        if ($closingLine === null) {
            return [[], $markdown];
        }

        $yaml = implode("\n", array_slice($lines, 1, $closingLine - 1));
        $frontmatter = Yaml::parse($yaml);

        if ($frontmatter === null) {
            $frontmatter = [];
        }

        if (! is_array($frontmatter)) {
            throw new InvalidArgumentException('Markdown frontmatter must contain a YAML mapping or list.');
        }

        $bodyLines = array_slice($lines, $closingLine + 1);

        while (($bodyLines[0] ?? null) === '') {
            array_shift($bodyLines);
        }

        return [$frontmatter, implode("\n", $bodyLines)];
    }

    private function normalizeBody(string $body): string
    {
        $lines = preg_split('/\r\n|\n|\r/', $body);

        if ($lines === false) {
            return $body;
        }

        $normalizedLines = [];
        $fenceCharacter = null;
        $fenceLength = 0;
        $insideComment = false;

        foreach ($lines as $line) {
            if ($fenceCharacter !== null) {
                $normalizedLines[] = $line;

                if ($this->isClosingFence($line, $fenceCharacter, $fenceLength)) {
                    $fenceCharacter = null;
                    $fenceLength = 0;
                }

                continue;
            }

            if (! $insideComment && preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $matches) === 1) {
                $fenceCharacter = $matches[1][0];
                $fenceLength = strlen($matches[1]);
                $normalizedLines[] = $line;

                continue;
            }

            $line = $this->stripComments($line, $insideComment);
            $line = $this->replaceWikiLinks($line);
            $line = $this->replaceCallouts($line);

            if (preg_match('/^\s*(?:#[\p{L}\p{N}_\/-]+)(?:\s+#[\p{L}\p{N}_\/-]+)*\s*$/u', $line) === 1) {
                $line = '';
            }

            $normalizedLines[] = $line;
        }

        return implode("\n", $normalizedLines);
    }

    private function isClosingFence(string $line, string $fenceCharacter, int $fenceLength): bool
    {
        $fence = preg_quote($fenceCharacter, '/');

        return preg_match('/^ {0,3}'.$fence.'{'.$fenceLength.',}[ \t]*$/', $line) === 1;
    }

    private function stripComments(string $line, bool &$insideComment): string
    {
        $result = '';
        $offset = 0;

        while (($markerPosition = strpos($line, '%%', $offset)) !== false) {
            if (! $insideComment) {
                $result .= substr($line, $offset, $markerPosition - $offset);
                $insideComment = true;
            } else {
                $insideComment = false;
            }

            $offset = $markerPosition + 2;
        }

        if (! $insideComment) {
            $result .= substr($line, $offset);
        }

        return $result;
    }

    private function replaceWikiLinks(string $line): string
    {
        return preg_replace_callback(
            '/!?\[\[([^\]|]+)(?:\|([^\]]+))?\]\]/u',
            static fn (array $matches): string => trim($matches[2] ?? $matches[1]),
            $line,
        ) ?? $line;
    }

    private function replaceCallouts(string $line): string
    {
        return preg_replace('/^(\s*>\s*)\[![\w-]+\](?:[ \t]*)/iu', '$1', $line) ?? $line;
    }

    /**
     * @return list<array{id: string, heading: string, level: int, content: string}>
     */
    private function extractSections(string $markdown): array
    {
        $lines = preg_split('/\n/', $markdown);

        if ($lines === false) {
            return [];
        }

        $sections = [];
        $currentSection = null;
        $contentLines = [];
        $idCounts = [];
        $fenceCharacter = null;
        $fenceLength = 0;

        foreach ($lines as $line) {
            if ($fenceCharacter !== null) {
                $contentLines[] = $line;

                if ($this->isClosingFence($line, $fenceCharacter, $fenceLength)) {
                    $fenceCharacter = null;
                    $fenceLength = 0;
                }

                continue;
            }

            if (preg_match('/^ {0,3}(`{3,}|~{3,})/', $line, $matches) === 1) {
                $fenceCharacter = $matches[1][0];
                $fenceLength = strlen($matches[1]);
                $contentLines[] = $line;

                continue;
            }

            if (preg_match('/^ {0,3}(#{1,4})[ \t]+(.+?)[ \t]*#*[ \t]*$/u', $line, $matches) !== 1) {
                $contentLines[] = $line;

                continue;
            }

            if ($currentSection !== null) {
                $currentSection['content'] = trim(implode("\n", $contentLines));
                $sections[] = $currentSection;
            }

            $heading = trim($matches[2]);
            $baseId = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', $heading) ?? '', '-'));
            $baseId = $baseId === '' ? 'section' : $baseId;
            $idCounts[$baseId] = ($idCounts[$baseId] ?? 0) + 1;

            $currentSection = [
                'id' => $idCounts[$baseId] === 1 ? $baseId : $baseId.'-'.$idCounts[$baseId],
                'heading' => $heading,
                'level' => strlen($matches[1]),
                'content' => '',
            ];
            $contentLines = [];
        }

        if ($currentSection !== null) {
            $currentSection['content'] = trim(implode("\n", $contentLines));
            $sections[] = $currentSection;
        }

        return $sections;
    }
}
