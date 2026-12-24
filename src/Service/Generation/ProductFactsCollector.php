<?php declare(strict_types=1);

namespace Ram\AiDataGenerator\Service\Generation;

use Shopware\Core\Content\Category\CategoryEntity;
use Shopware\Core\Content\Product\ProductEntity;
use Shopware\Core\Content\Property\Aggregate\PropertyGroupOption\PropertyGroupOptionEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;

/**
 * Loads a product and reduces it to the stable facts the AI may see.
 */
readonly class ProductFactsCollector
{
    public function __construct(
        private EntityRepository $productRepository,
    ) {
    }

    /**
     * @return array<string, mixed>|null null if the product does not exist
     */
    public function collect(string $productId, Context $context): ?array
    {
        $criteria = new Criteria([$productId]);
        $criteria->addAssociation('manufacturer');
        $criteria->addAssociation('properties.group');
        $criteria->addAssociation('children.options.group');
        $criteria->addAssociation('categories');

        $product = $this->productRepository->search($criteria, $context)->first();

        if (!$product instanceof ProductEntity) {
            return null;
        }

        $variantOptions = [];
        foreach ($product->getChildren() ?? [] as $variant) {
            foreach ($variant->getOptions() ?? [] as $option) {
                $variantOptions[] = $option;
            }
        }

        $facts = [
            'name' => $product->getTranslation('name'),
            'manufacturer' => $product->getManufacturer()?->getTranslation('name'),
            'categories' => $this->translatedNames($product->getCategories() ?? []),
            'properties' => $this->groupOptions($product->getProperties() ?? []),
            'variantOptions' => $this->groupOptions($variantOptions),
        ];

        // Leave out everything empty: the AI should only see facts that exist.
        return array_filter($facts, static fn ($value): bool => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * Groups options by their group name, e.g. ['Colour' => ['red', 'blue']].
     * Each value appears only once, even if many variants share it.
     *
     * @param iterable<PropertyGroupOptionEntity> $options
     *
     * @return array<string, list<string>>
     */
    private function groupOptions(iterable $options): array
    {
        $grouped = [];

        foreach ($options as $option) {
            $group = (string) $option->getGroup()?->getTranslation('name');
            $value = (string) $option->getTranslation('name');

            if ($group === '' || $value === '') {
                continue;
            }

            $grouped[$group][$value] = $value;
        }

        return array_map(array_values(...), $grouped);
    }

    /**
     * @param iterable<CategoryEntity> $categories
     *
     * @return list<string>
     */
    private function translatedNames(iterable $categories): array
    {
        $names = [];

        foreach ($categories as $category) {
            $name = (string) $category->getTranslation('name');

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }
}