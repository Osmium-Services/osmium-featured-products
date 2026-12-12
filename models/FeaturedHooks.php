<?php

declare(strict_types=1);

namespace Osmium\Services\FeaturedProducts\Models;

use Osmium\Core\Library\OsmiumPDO;
use Osmium\Core\Models\Model;

/**
 * The handlers for the core hooks this service listens to.
 */
class FeaturedHooks
{
    /**
     * featured.products: the featured product ids in display order, for core to turn into product cards.
     *
     * @param array{dataSource: \Osmium\Core\Library\OsmiumPDO} $payload
     * @return array{productIds: int[]}
     */
    public static function featuredProducts(array $payload): array
    {
        return ['productIds' => (new FeaturedProduct($payload['dataSource']))->listProductIds()];
    }

    /**
     * dashboard.widgets: a card when a slot is empty or points at a product that cannot be shown.
     *
     * @param array{osmium: \Osmium\Core\Osmium, role: string} $payload
     * @return array<string, mixed>|null
     */
    public static function dashboard(array $payload): ?array
    {
        $osmium = $payload['osmium'];
        $slots = (new FeaturedProduct(self::database($osmium)))->listCurrent();
        $pagesById = Model::pagesById();
        $imagesRoot = $_SERVER['DOCUMENT_ROOT'] . self::config($osmium)->site->imagesPath;

        $problems = [];
        foreach ($slots as $slot) {
            $page = $pagesById[$slot['page_id']] ?? null;
            $thumbnail = FeaturedRules::thumbnailPath($slot['brand_name'] ?? '', $slot['model_name'] ?? '');
            $issues = FeaturedRules::issues(
                slot: $slot,
                pageIsLive: $page !== null && $page['deleted_at'] === null,
                hasThumbnail: \file_exists($imagesRoot . $thumbnail),
            );
            if ($issues !== []) $problems[] = ['title' => \trim(($slot['brand_name'] ?? '') . ' ' . ($slot['model_name'] ?? '')), 'issues' => $issues];
        }

        return FeaturedWidget::build(emptyCount: FeaturedProduct::SLOT_COUNT - \count($slots), problems: $problems);
    }

    /** @param \Osmium\Core\Osmium $osmium */
    private static function config(object $osmium): \Osmium\Core\Config
    {
        return $osmium->config ?? throw new \LogicException('The service needs the site config');
    }

    /** @param \Osmium\Core\Osmium $osmium */
    private static function database(object $osmium): OsmiumPDO
    {
        return $osmium->dataSource ?? throw new \LogicException('The service needs a database connection');
    }
}
