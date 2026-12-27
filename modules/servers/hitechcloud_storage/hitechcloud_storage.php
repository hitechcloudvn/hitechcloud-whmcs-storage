<?php

/**
 * HiTechCloud Cloud storage (S3, vStorage, NAS) — WHMCS provisioning module (hitechcloud_storage).
 *
 * Resells HiTechCloud Cloud storage (S3, vStorage, NAS) through the User API. Requires the core addon
 * (modules/addons/hitechcloud, repository hitechcloud-whmcs-core): it holds the API client,
 * the encrypted token, logging, product import and the daily sync.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

const HITECHCLOUD_STORAGE_CORE_MISSING = 'HiTechCloud core addon is not installed: install hitechcloud-whmcs-core into modules/addons/hitechcloud first.';

function hitechcloud_storage_core(): ?\HiTechCloud\Reseller\Whmcs\ServerModule
{
    static $module = null;
    if ($module === null) {
        $bootstrap = (defined('ROOTDIR') ? ROOTDIR : dirname(__DIR__, 3)) . '/modules/addons/hitechcloud/bootstrap.php';
        if (!is_file($bootstrap)) {
            return null;
        }
        require_once $bootstrap;
        require_once __DIR__ . '/lib/StorageGroup.php';
        $module = hitechcloud_reseller_server_module(new \HiTechCloud\Reseller\Group\StorageGroup());
    }

    return $module;
}

/** @return array<string, mixed> */
function hitechcloud_storage_MetaData(): array
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->metaData() : ['DisplayName' => 'HiTechCloud Cloud storage (S3, vStorage, NAS) (core missing)', 'APIVersion' => '1.1', 'RequiresServer' => false];
}

/** @return array<string, array<string, mixed>> */
function hitechcloud_storage_ConfigOptions(): array
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->configOptions() : ['Core' => ['Type' => 'text', 'Description' => HITECHCLOUD_STORAGE_CORE_MISSING]];
}

/**
 * @param array<string, mixed> $params
 * @return array<int|string, string>
 */
function hitechcloud_storage_ProductLoader(array $params): array
{
    $m = hitechcloud_storage_core();
    if ($m === null) {
        throw new \RuntimeException(HITECHCLOUD_STORAGE_CORE_MISSING);
    }

    return $m->productLoader($params);
}

/**
 * @param array<string, mixed> $params
 * @return array{success: bool, error?: string}
 */
function hitechcloud_storage_TestConnection(array $params): array
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->testConnection($params) : ['success' => false, 'error' => HITECHCLOUD_STORAGE_CORE_MISSING];
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_CreateAccount(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->create($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_SuspendAccount(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->suspend($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_UnsuspendAccount(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->unsuspend($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_TerminateAccount(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->terminate($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_ChangePackage(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->changePackage($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_Renew(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->renew($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/**
 * @param array<string, mixed> $params
 * @return array<string, string>
 */
function hitechcloud_storage_AdminServicesTabFields(array $params): array
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->adminServicesTabFields($params) : ['HiTechCloud' => HITECHCLOUD_STORAGE_CORE_MISSING];
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_AdminServicesTabFieldsSave(array $params): void
{
    $m = hitechcloud_storage_core();
    if ($m !== null) {
        $m->adminServicesTabFieldsSave($params);
    }
}

/** @return array<string, string> */
function hitechcloud_storage_AdminCustomButtonArray(): array
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->adminButtons() : [];
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_syncnow(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->syncNow($params) : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/**
 * @param array<string, mixed> $params
 * @return array<string, mixed>
 */
function hitechcloud_storage_ClientArea(array $params): array
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->clientArea($params) : ['templatefile' => 'templates/clientarea', 'vars' => ['hc_error' => HITECHCLOUD_STORAGE_CORE_MISSING, 'hc_actions' => [], 'hc_sections' => [], 'hc_result' => null]];
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_action_show_credentials(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->runAction($params, 'show_credentials')->whmcs() : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_action_bucket_create(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->runAction($params, 'bucket_create')->whmcs() : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_action_bucket_delete(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->runAction($params, 'bucket_delete')->whmcs() : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_action_subuser_create(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->runAction($params, 'subuser_create')->whmcs() : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_action_subuser_delete(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->runAction($params, 'subuser_delete')->whmcs() : HITECHCLOUD_STORAGE_CORE_MISSING;
}

/** @param array<string, mixed> $params */
function hitechcloud_storage_action_rotate_key(array $params): string
{
    $m = hitechcloud_storage_core();

    return $m !== null ? $m->runAction($params, 'rotate_key')->whmcs() : HITECHCLOUD_STORAGE_CORE_MISSING;
}

