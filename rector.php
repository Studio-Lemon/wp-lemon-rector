<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddVoidReturnTypeWhereNoReturnRector;


$path = __DIR__;

$projectRoot = dirname($path, 3);
$themesDir = $projectRoot . '/web/app/themes';

if (is_dir($themesDir)) {
   $paths = [$themesDir];
   $skipPaths = [
      $themesDir . '/wp-lemon/*',
      $themesDir . '/*/vendor/*',
      $themesDir . '/*/node_modules/*',
      $themesDir . '/*/resources/*',
   ];
} elseif (is_file($projectRoot . '/style.css')) {
   $paths = [$projectRoot];
   $skipPaths = [
      $projectRoot . '/vendor/*',
      $projectRoot . '/node_modules/*',
      $projectRoot . '/resources/*',
   ];
} elseif (is_dir($path . '/tests/blocks')) {
   // Running tests on the package itself
   $paths = [$path . '/tests/'];
   $skipPaths = [];
} else {
   $paths = [$projectRoot];
   $skipPaths = [$projectRoot . '/vendor/*', $projectRoot . '/node_modules/*'];
}

return RectorConfig::configure()
   ->withPaths($paths)
   ->withPhpSets(
      php83: true,
   )
   ->withSkip($skipPaths)
   ->withPreparedSets(
      deadCode: true,
      codeQuality: true,
      codingStyle: true,
      typeDeclarations: true,
      privatization: true,
   )
   ->withSkip([
      // Skip rules that might be too aggressive for WordPress projects
      ReadOnlyPropertyRector::class,
      RemoveUselessParamTagRector::class,
      RemoveUselessReturnTagRector::class,
   ])
   ->withRules([
      // Class and presentation helpers
      \WP_Lemon\Package\Rector\ClassesArrayToAddClassMethodRector::class,
      \WP_Lemon\Package\Rector\MergeConsecutiveAddClassCallsRector::class,
      \WP_Lemon\Package\Rector\SiteIconsAttributesToConstructorRector::class,

      // Attribute-specific helpers (more specific first)
      \WP_Lemon\Package\Rector\AttributesAlignToSetAlignmentRector::class,
      \WP_Lemon\Package\Rector\AttributesIdToSetAnchorRector::class,
      \WP_Lemon\Package\Rector\AttributesArrayToSetAttributeMethodRector::class,

      // Field helpers
      \WP_Lemon\Package\Rector\FieldsArrayToGetFieldMethodRector::class,
      \WP_Lemon\Package\Rector\AcfInitToIncludeFieldsRector::class,

      // Property to method transformations
      \WP_Lemon\Package\Rector\IsPreviewPropertyToMethodRector::class,
      \WP_Lemon\Package\Rector\BlockDisabledPropertyToMethodRector::class,

      // Inner block transformation
      \WP_Lemon\Package\Rector\InnerBlocksStringToMethodRector::class,
   ])
   ->withImportNames(
      importShortClasses: false,
      removeUnusedImports: true,
   );
