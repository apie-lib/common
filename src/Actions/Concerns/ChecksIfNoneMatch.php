<?php
namespace Apie\Common\Actions\Concerns;

trait ChecksIfNoneMatch
{
    private function ifNoneMatchIncludes(string $ifNoneMatch, string $etag): bool
    {
        preg_match_all('/(?:W\/)?"[^"]*"|\*/', $ifNoneMatch, $matches);
        $currentEtag = '"' . $etag . '"';
        foreach ($matches[0] as $candidate) {
            if ($candidate === '*' || preg_replace('/^W\//', '', $candidate) === $currentEtag) {
                return true;
            }
        }

        return false;
    }
}
