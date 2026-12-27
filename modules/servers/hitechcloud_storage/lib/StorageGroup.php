<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Group;

use HiTechCloud\Reseller\Action;
use HiTechCloud\Reseller\ActionResult;
use HiTechCloud\Reseller\ApiClient;
use HiTechCloud\Reseller\ServiceGroup;
use HiTechCloud\Reseller\ServiceMethods;

/**
 * vStorage, Cloud Object Storage, Enterprise File Storage, HA-NAS, Hybrid Cloud Storage.
 * S3-compatible services expose buckets, sub-users and keys; the secret key is only fetched
 * when the customer asks for it (GET /s3/credentials), never on page load.
 */
final class StorageGroup extends ServiceGroup
{
    public function slug(): string
    {
        return 'storage';
    }

    public function title(): array
    {
        return self::t('Lưu trữ đám mây', 'Cloud storage');
    }

    public function categoryKeywords(): array
    {
        return ['storage', 'lưu trữ', 's3', 'nas', 'vstorage', 'object'];
    }

    public function actions(): array
    {
        $bucket = Action::input('bucket', self::t('Tên bucket', 'Bucket name'));

        return [
            new Action('show_credentials', self::t('Hiện khoá S3', 'Show S3 keys'), [['GET /service/@id/s3/credentials']],
                static function (ApiClient $api, int $id): ActionResult {
                    $res = $api->get('/service/' . $id . '/s3/credentials');

                    return ActionResult::ok('credentials', self::pick($res, ['endpoint', 'region', 'access_key', 'secret_key', 'bucket_prefix']));
                }),
            new Action('bucket_create', self::t('Tạo bucket', 'Create bucket'), [['POST /service/@id/s3/buckets']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $name = strtolower(trim((string) $in['bucket']));
                    if (!preg_match('/^[a-z0-9][a-z0-9.\-]{1,61}[a-z0-9]$/', $name)) {
                        return ActionResult::fail('invalid bucket name');
                    }
                    $api->post('/service/' . $id . '/s3/buckets', ['name' => $name]);

                    return ActionResult::ok('bucket created');
                }, true, false, [$bucket]),
            new Action('bucket_delete', self::t('Xoá bucket (phải rỗng)', 'Delete bucket (must be empty)'), [['DELETE /service/@id/s3/buckets/@bucket']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $api->delete('/service/' . $id . '/s3/buckets/' . rawurlencode(trim((string) $in['bucket'])));

                    return ActionResult::ok('bucket deleted');
                }, true, true, [$bucket]),
            new Action('subuser_create', self::t('Tạo sub-user', 'Create sub-user'), [['POST /service/@id/s3/subusers']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $res = $api->post('/service/' . $id . '/s3/subusers', ['name' => (string) $in['subuser'], 'access' => (string) ($in['access'] ?? 'readwrite')]);

                    return ActionResult::ok('sub-user created', self::pick($res, ['subuser', 'access_key', 'secret_key']));
                }, true, false, [
                    Action::input('subuser', self::t('Tên sub-user', 'Sub-user name')),
                    Action::input('access', self::t('Quyền (read/write/readwrite/full)', 'Access (read/write/readwrite/full)'), 'text', false),
                ]),
            new Action('subuser_delete', self::t('Xoá sub-user', 'Delete sub-user'), [['DELETE /service/@id/s3/subusers/@subuser']],
                static function (ApiClient $api, int $id, array $in): ActionResult {
                    $api->delete('/service/' . $id . '/s3/subusers/' . rawurlencode((string) $in['subuser']));

                    return ActionResult::ok('sub-user deleted');
                }, true, true, [Action::input('subuser', self::t('Tên sub-user', 'Sub-user name'))]),
            new Action('rotate_key', self::t('Tạo lại khoá S3', 'Rotate S3 key'), [['POST /service/@id/s3/key']],
                static function (ApiClient $api, int $id): ActionResult {
                    $res = $api->post('/service/' . $id . '/s3/key');

                    return ActionResult::ok('key rotated — applications using the old key stop working', self::pick($res, ['access_key', 'secret_key']));
                }, true, true),
        ];
    }

    public function overview(ApiClient $api, int $serviceId, ServiceMethods $methods): array
    {
        $data = parent::overview($api, $serviceId, $methods);
        if ($methods->has('GET', '/service/@id/s3')) {
            $data['s3'] = self::pick($api->get('/service/' . $serviceId . '/s3'), ['endpoint', 'region', 'access_key', 'uid', 'bucket_prefix', 'status']);
        }
        if ($methods->has('GET', '/service/@id/s3/usage')) {
            $data['usage'] = $api->get('/service/' . $serviceId . '/s3/usage');
        }
        if ($methods->has('GET', '/service/@id/s3/buckets')) {
            $res = $api->get('/service/' . $serviceId . '/s3/buckets');
            $data['buckets'] = $res['buckets'] ?? $res;
        }

        return $data;
    }

    /**
     * Keys of interest from a response that may wrap them one level deep.
     *
     * @param array<mixed> $res
     * @param list<string> $keys
     * @return array<string, mixed>
     */
    private static function pick(array $res, array $keys): array
    {
        $src = $res;
        foreach (['s3', 'credentials', 'data', 'subuser', 'key'] as $wrap) {
            if (isset($res[$wrap]) && is_array($res[$wrap])) {
                $src = $res[$wrap] + $src;
            }
        }
        $out = [];
        foreach ($keys as $k) {
            if (isset($src[$k]) && is_scalar($src[$k])) {
                $out[$k] = $src[$k];
            }
        }

        return $out;
    }
}
