<?php

declare(strict_types=1);

namespace BlackCat\Community\Security;

use BlackCat\Community\Config\CommunityConfig;

final class SecurityChecklist
{
    /**
     * @return array<string,mixed>
     */
    public function evaluate(CommunityConfig $config): array
    {
        $rules = $config->securityRules();
        $requiredTags = array_values(array_filter(array_map('strval', $rules['required_program_tags'] ?? [])));
        $requiredRegions = array_values(array_filter(array_map('strval', $rules['required_regions'] ?? [])));

        $missingOwners = [];
        $missingTags = [];
        foreach ($config->programs()->all() as $program) {
            if ($program->owner() === '') {
                $missingOwners[] = $program->id();
            }

            foreach ($requiredTags as $tag) {
                if (!in_array($tag, $program->tags(), true)) {
                    $missingTags[$program->id()][] = $tag;
                }
            }
        }

        $coveredRegions = [];
        foreach ($config->ambassadors()->all() as $ambassador) {
            foreach ($ambassador->regions() as $region) {
                $coveredRegions[$region] = true;
            }
        }

        $missingRegions = array_values(array_diff($requiredRegions, array_keys($coveredRegions)));

        $missingTags = array_filter($missingTags, static fn (array $tags): bool => $tags !== []);
        $passed = $missingOwners === [] && $missingTags === [] && $missingRegions === [];

        return [
            'missing_program_owners' => $missingOwners,
            'missing_program_tags' => $missingTags,
            'regions_covered' => array_keys($coveredRegions),
            'missing_regions' => $missingRegions,
            'ambassadors' => count($config->ambassadors()->all()),
            'passed' => $passed,
        ];
    }
}
