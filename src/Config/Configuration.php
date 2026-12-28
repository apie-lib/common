<?php
namespace Apie\Common\Config;

use Apie\Common\ValueObjects\EntityNamespace;
use Apie\DoctrineEntityDatalayer\IndexStrategy\DirectIndexStrategy;
use Apie\IanaValueObjects\LanguageAndRegion;
use PrinsFrank\Standards\Language\LanguageAlpha2;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Configuration
 */
abstract class Configuration implements ConfigurationInterface
{
    private const ENABLE_CONFIGS = [
        'enable_basic_auth' => 'Apie\Common\BasicAuth\AddBasicAuthContextBuilder',
        'enable_ai_instructor' => 'Apie\AiInstructor\AiInstructor',
        'enable_common_plugin' => 'Apie\ApieCommonPlugin\ApieCommonPlugin',
        'enable_cms' => 'Apie\Cms\RouteDefinitions\CmsRouteDefinitionProvider',
        'enable_cms_dropdown' => 'Apie\CmsApiDropdownOption\RouteDefinitions\DropdownOptionsForExistingObjectRouteDefinition',
        'enable_doctrine_entity_converter' => 'Apie\DoctrineEntityConverter\OrmBuilder',
        'enable_doctrine_entity_datalayer' => 'Apie\DoctrineEntityDatalayer\DoctrineEntityDatalayer',
        'enable_export' => 'Apie\Export\EntityExport',
        'enable_faker' => 'Apie\Faker\ApieObjectFaker',
        'enable_ftp' => 'Apie\FtpServer\FtpServerCommand',
        'enable_exchangerate' => 'Apie\ExchangeRate\ExchangeRateService',
        'enable_graphql' => 'Apie\Graphql\Factories\GraphqlSchemaFactory',
        'enable_maker' => 'Apie\Maker\Utils',
        'enable_mcp_server' => 'Apie\McpServer\RunMcpServerCommand',
        'enable_oauth_server' => 'Apie\OauthServer\Tokens\TokenService',
        'enable_rest_api' => 'Apie\RestApi\OpenApi\OpenApiGenerator',
        'enable_console' => 'Apie\Console\ConsoleCommandFactory',
        'enable_twig_template_layout_renderer' => 'Apie\TwigTemplateLayoutRenderer\TwigRenderer',
        'enable_typescript_client_builder' => 'Apie\TypescriptClientBuilder\RouteDefinitions\CodeRouteDefinitionProvider',
        'enable_webdav' => 'Apie\Webdav\Controller\WebdavController',
    ];

    abstract protected function addCmsOptions(ArrayNodeDefinition $arrayNode): void;

    abstract protected function addApiOptions(ArrayNodeDefinition $arrayNode): void;

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('apie');

        $children = $treeBuilder->getRootNode()->children();
        $children->booleanNode('enable_core')->defaultValue(true)->end();
        $children->scalarNode('encryption_key')->end();
        $cmsConfig = $children->arrayNode('cms');
        $cmsConfig->children()
          ->scalarNode('base_url')->defaultValue('/cms')->end()
          ->integerNode('max_stored_form_states')->min(1)->defaultValue(10)->info('Maximum number of forms of which the filled in values and validation errors are remembered in the session.')->end()
          ->arrayNode('asset_folders')->scalarPrototype()->end()
        ->end();
        $this->addCmsOptions($cmsConfig);
        $apiConfig = $children->arrayNode('rest_api');
        $apiConfig->children()
          ->scalarNode('base_url')->defaultValue('/api')->end()
        ->end();
        $this->addApiOptions($apiConfig);

        $openApiConfig = $children->arrayNode('open_api');
        $openApiConfig->children()
            ->integerNode('max_enum_size')->defaultValue(100)->end()
        ->end();

        $ftpConfig = $children->arrayNode('ftp_server');
        $ftpConfig->children()
          ->scalarNode('public_ip')->defaultValue('127.0.0.1')->end()
          ->scalarNode('passive_min_port')->defaultValue('49152')->end()
          ->scalarNode('passive_max_port')->defaultValue('65534')->end()
        ->end();

        $oauthConfig = $children->arrayNode('oauth_server');
        $oauthConfig->children()
          ->scalarNode('base_url')->defaultValue('/oauth')->end()
          ->integerNode('access_token_lifetime')->min(1)->defaultValue(3600)->end()
          ->integerNode('authorization_code_lifetime')->min(1)->defaultValue(60)->end()
          ->integerNode('refresh_token_lifetime')->min(0)->defaultValue(2592000)->info('Lifetime in seconds of refresh tokens, 0 disables refresh tokens.')->end()
          ->scalarNode('private_key')->defaultNull()->info('RSA private key (PEM contents or path to a PEM file) to sign OpenID Connect id tokens with RS256 and publish the public key on the jwks endpoint. Without it id tokens are signed with HS256.')->end()
          ->booleanNode('add_to_openapi')->defaultTrue()->info('Adds the OAuth2 login to the OpenAPI spec of the rest api.')->end()
          ->booleanNode('swagger_client')->defaultTrue()->info("Registers a client with id 'swagger' for the swagger ui of the rest api, if rest api and add_to_openapi are enabled.")->end()
          ->arrayNode('clients')
            ->useAttributeAsKey('id')
            ->arrayPrototype()
              ->children()
                ->arrayNode('redirect_uris')->scalarPrototype()->end()->end()
                ->scalarNode('secret')->defaultNull()->end()
                ->scalarNode('name')->end()
              ->end()
            ->end()
          ->end()
        ->end();

        $ftpConfig = $children->arrayNode('graphql');
        $ftpConfig->children()
          ->scalarNode('base_url')->defaultValue('graphql')->end()
        ->end();

        $aiConfig = $children->arrayNode('ai')
          ->addDefaultsIfNotSet();
        $aiConfig->children()
            ->scalarNode('base_url')->defaultValue('https://api.openai.com/v1')->end()
            ->scalarNode('api_key')->defaultValue('no-value')->end()
            ->scalarNode('chat_model')->defaultValue('gpt-4o-mini')->end()
        ->end();

        $children->arrayNode('datalayers')
                ->children()
                    ->scalarNode('default_datalayer')->isRequired()->end()
                    ->arrayNode('context_mapping')
                        ->useAttributeAsKey('name')
                        ->arrayPrototype()
                            ->isRequired()
                            ->children()
                                ->scalarNode('default_datalayer')->isRequired()->end()
                                ->arrayNode('entity_mapping')
                                    ->useAttributeAsKey('class')
                                    ->scalarPrototype()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('doctrine')
                ->children()
                    ->arrayNode('indexing')
                        ->children()
                            ->enumNode('type')->values(['direct', 'late', 'background', 'custom'])->defaultValue('direct')->end()
                            ->scalarNode('service')->defaultValue(DirectIndexStrategy::class)->end()
                        ->end()
                    ->end()
                    ->scalarNode('build_once')->defaultValue(false)->end()
                    ->scalarNode('run_migrations')->defaultValue(true)->end()
                    ->arrayNode('connection_params')
                      ->defaultValue(['driver' => 'pdo_sqlite'])
                      ->useAttributeAsKey('class')
                      ->scalarPrototype()
                      ->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('storage')
              ->arrayPrototype()
                ->children()
                  ->scalarNode('class')->isRequired()->end()
                  ->arrayNode('options')->defaultValue([])
                    ->scalarPrototype()
                    ->end()
                  ->end()
                ->end()
              ->end()
            ->end()
            ->arrayNode('maker')
                ->children()
                  ->scalarNode('target_path')->defaultValue(false)->end()
                  ->scalarNode('target_namespace')->defaultValue('App\Apie')->end()
                ->end()
            ->end()
            ->scalarNode('language_typehint')->defaultValue(self::getDefaultLanguageTypehint())->end()
            ->arrayNode('bounded_contexts')
                ->useAttributeAsKey('name')
                ->arrayPrototype()
                ->beforeNormalization()
                    ->always(
                        function (array $v) {
                            if (empty($v['policies_folder']) && !empty($v['entities_folder'])) {
                                $v['policies_folder'] = rtrim($v['entities_folder'], '/\\') . '/../Policies';
                            }

                            if (empty($v['policies_namespace']) && !empty($v['entities_namespace'])) {
                                $entityNamespace = EntityNamespace::fromNative($v['entities_namespace']);
                                $v['policies_namespace'] = $entityNamespace->getParentNamespace()->getChildNamespace('Policies')->toNative();
                            }

                            return $v;
                        }
                    )->end()
                    ->children()
                        ->scalarNode('entities_folder')->isRequired()->end()
                        ->scalarNode('entities_namespace')->isRequired()->end()
                        ->scalarNode('actions_folder')->isRequired()->end()
                        ->scalarNode('actions_namespace')->isRequired()->end()
                        ->scalarNode('policies_folder')->defaultNull()->end()
                        ->scalarNode('policies_namespace')->defaultNull()->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('scan_bounded_contexts')
                ->children()
                    ->scalarNode('search_path')->end()
                    ->scalarNode('search_namespace')->end()
                ->end()
            ->end();
        $childNode = $treeBuilder->getRootNode()->children();
        foreach (self::ENABLE_CONFIGS as $configKey => $classNameToExist) {
            $childNode->booleanNode($configKey)->defaultValue(class_exists($classNameToExist));
        }
        $childNode->scalarNode('remote_mcp_path')->defaultValue(null)->end();
        return $treeBuilder;
    }

    public static function getDefaultLanguageTypehint(): ?string
    {
        $languageTypehint = null;
        if (class_exists(LanguageAlpha2::class)) {
            $languageTypehint = LanguageAlpha2::class;
        }
        if (class_exists(LanguageAndRegion::class)) {
            $languageTypehint = LanguageAndRegion::class;
        }
        return $languageTypehint;
    }
}
