<?php
/**
 * CacheService.php
 * @author cdyun(121625706@qq.com)
 * @date 2026/12/7 20:26
 */

declare(strict_types=1);

namespace Cdyun\WebmanJwt;

class CacheService
{
    /**
     * Cache缓存驱动实例
     */
    protected static mixed $instance = null;

    /**
     * 按优先级排列的候选驱动类
     */
    private const DRIVERS = [
        "support\\Cache",
        "support\\think\\Cache",
        "Cdyun\\WebmanCache\\Cache",
    ];

    /**
     * 缓存标签，默认为token
     * @var string
     */
    private const DEFAULT_TAG = "token";

    // 禁止外部直接 new
    private function __construct() {}

    /**
     * 获取缓存驱动实例（单例）
     */
    private static function getInstance()
    {
        if (self::$instance === null) {
            foreach (self::DRIVERS as $driver) {
                if (class_exists($driver)) {
                    self::$instance = new $driver();
                    return self::$instance;
                }
            }
            throw new \RuntimeException("缺少Cache缓存驱动");
        }

        return self::$instance;
    }

    /**
     * 缓存句柄
     */
    private static function cacheHandler()
    {
        $store = JwtEnforcer::getConfig("cache_store", "redis");
        return self::getInstance()->store($store);
    }

    /**
     * 获取缓存标签
     * @param string $tagName
     * @return string|array
     */
    private static function getTag(string $tagName): string|array
    {
        //默认标签
        return [self::DEFAULT_TAG, $tagName];
    }

    /**
     * 缓存
     * @param string $key - 缓存key
     * @param mixed $value - 缓存值
     * @param string $tagName - 标签名称
     * @return bool
     */
    public static function set(string $key, mixed $value, string $tagName): bool
    {
        try {
            $config = JwtEnforcer::getConfig();
            $leeway = $config['leeway'] ?? 60;
            $exp = $config['refresh_exp'] ?? 60;
            $ttl = (int)$exp + (int)$leeway;

            return self::cacheHandler()->tag(self::getTag($tagName))->set($key, $value, $ttl);
        } catch (\RuntimeException $e) {
            throw new \RuntimeException($e->getMessage());
        }
    }

    /**
     * 获取缓存
     * @param string $key - 缓存key
     * @return mixed
     */
    public static function get(string $key): mixed
    {
        try {
            return self::cacheHandler()->get($key);
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage());
        }
    }

    /**
     * 获取缓存并删除缓存
     * @param string $key
     * @return mixed
     */
    public static function pull(string $key): mixed
    {
        return self::cacheHandler()->pull($key);
    }

    /**
     * 删除缓存
     * @param string $key
     * @return bool
     */
    public static function delete(string $key): bool
    {
        try {
            return self::cacheHandler()->delete($key);
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage());
        }
    }

    /**
     * 清空指定标签下的缓存
     * @param string|array $tagName - 标签名称
     * @return bool
     */
    public static function clear(string|array $tagName): bool
    {
        return self::cacheHandler()->tag($tagName)->clear();
    }
}
