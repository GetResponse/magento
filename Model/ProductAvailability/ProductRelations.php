<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Model\ProductAvailability;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\ResourceModel\Product\Relation;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Parent and child product IDs from catalog_product_relation, read for many products at once.
 *
 * Uses Relation methods where the Magento version has them and the same query otherwise.
 */
class ProductRelations
{
    /** @var Relation */
    private $productRelation;
    /** @var MetadataPool */
    private $metadataPool;

    /**
     * @param Relation $productRelation
     * @param MetadataPool $metadataPool
     */
    public function __construct(Relation $productRelation, MetadataPool $metadataPool)
    {
        $this->productRelation = $productRelation;
        $this->metadataPool = $metadataPool;
    }

    /**
     * Get IDs of parents of the given products.
     *
     * @param int[] $childIds
     * @return array<int,int[]> Parent IDs by child ID.
     */
    public function getParentIdsByChildId(array $childIds): array
    {
        if (empty($childIds)) {
            return [];
        }

        // Magento 2.4.2 and later.
        if (method_exists($this->productRelation, 'getRelationsByChildren')) {
            return $this->toIntegers($this->productRelation->getRelationsByChildren($childIds));
        }

        return $this->fetchRelations('relation.child_id', $childIds, 'child_id', 'parent_id');
    }

    /**
     * Get IDs of children of the given products.
     *
     * @param int[] $parentIds
     * @return array<int,int[]> Child IDs by parent ID.
     */
    public function getChildIdsByParentId(array $parentIds): array
    {
        if (empty($parentIds)) {
            return [];
        }

        // Magento 2.4.9 and later.
        if (method_exists($this->productRelation, 'getRelationsByParent')) {
            return $this->toIntegers($this->productRelation->getRelationsByParent($parentIds));
        }

        return $this->fetchRelations('parent.entity_id', $parentIds, 'parent_id', 'child_id');
    }

    /**
     * Read relations filtered by the given column, as in Relation::getRelationsByChildren() and getRelationsByParent().
     *
     * The relation table links a parent by its link field (row_id in Adobe Commerce), so the parent's
     * entity_id comes from catalog_product_entity.
     *
     * @param string $filterColumn relation.child_id or parent.entity_id
     * @param int[] $productIds
     * @param string $keyColumn child_id or parent_id (the parent's entity_id)
     * @param string $valueColumn the other of the two
     * @return array<int,int[]>
     */
    private function fetchRelations(
        string $filterColumn,
        array $productIds,
        string $keyColumn,
        string $valueColumn
    ): array {
        $connection = $this->productRelation->getConnection();
        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $select = $connection->select()
            ->from(['relation' => $this->productRelation->getMainTable()], ['child_id'])
            ->join(
                ['parent' => $this->productRelation->getTable('catalog_product_entity')],
                'parent.' . $linkField . ' = relation.parent_id',
                ['parent_id' => 'entity_id']
            )
            ->where($filterColumn . ' IN (?)', $productIds);

        $idsByProductId = [];
        foreach ($connection->fetchAll($select) as $relation) {
            $idsByProductId[(int)$relation[$keyColumn]][] = (int)$relation[$valueColumn];
        }

        return $idsByProductId;
    }

    /**
     * Cast IDs returned by Magento, which come from the database as strings.
     *
     * @param array $idsByProductId
     * @return array<int,int[]>
     */
    private function toIntegers(array $idsByProductId): array
    {
        $result = [];

        foreach ($idsByProductId as $productId => $ids) {
            $result[(int)$productId] = array_map('intval', $ids);
        }

        return $result;
    }
}
