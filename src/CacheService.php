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
        "Cdyun\\WebmanCache\\Cache",
        "support\\think\\Cache",
        "support\\Cache",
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
                    self::$instance = $driver;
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
        return self::getInstance()::store($store);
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
        // 调用清洗方法
        $safeKey = self::cleanKey($key);
        try {
            $config = JwtEnforcer::getConfig();
            $leeway = $config["leeway"] ?? 60;
            $exp = $config["refresh_exp"] ?? 60;
            $ttl = (int) $exp + (int) $leeway;

            $handler = self::cacheHandler();

            return self::hasTag()
                ? $handler
                    ->tag(self::getTag($tagName))
                    ->set($safeKey, $value, $ttl)
                : $handler->set($safeKey, $value, $ttl);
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
        // 调用清洗方法
        $safeKey = self::cleanKey($key);
        try {
            return self::cacheHandler()->get($safeKey);
        } catch (\Throwable $e) {
            throw new \RuntimeException($e->getMessage());
        }
    }

    /**
     * 判断Cache驱动是否支持 tag 方法
     * @return bool
     */
    public static function hasTag()
    {
        $handler = self::cacheHandler();
        return method_exists($handler, "tag");
    }

    /**
     * 获取缓存并删除缓存
     * @param string $key
     * @return mixed
     */
    public static function pull(string $key): mixed
    {
        // 调用清洗方法
        $safeKey = self::cleanKey($key);
        return self::cacheHandler()->pull($safeKey);
    }

    /**
     * 删除缓存
     * @param string $key
     * @return bool
     */
    public static function delete(string $key): bool
    {
        // 调用清洗方法
        $safeKey = self::cleanKey($key);
        try {
            return self::cacheHandler()->delete($safeKey);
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
        $handler = self::cacheHandler();

        return self::hasTag()
            ? $handler->tag($tagName)->clear()
            : $handler->clear();
    }

    /**
     * 清洗缓存键，替换掉 PSR-6 不允许的保留字符
     * webman/cache 的redis 强制 PSR-6 不允许的保留字符
     * webman/think-cache 允许
     * @param string $key 原始键名
     * @return string 合法的缓存键
     */
    public static function cleanKey(string $key): string
    {
        // 将 PSR-6 保留的 {}()/\@: 全部替换为下划线
        return self::hasTag()
            ? $key
            : str_replace(["{", "}", "(", ")", "/", "\\", "@", ":"], "_", $key);
    }
}
