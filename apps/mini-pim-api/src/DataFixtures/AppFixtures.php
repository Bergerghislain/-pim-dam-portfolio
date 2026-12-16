<?php

namespace App\DataFixtures;

use App\Entity\AttributeDefinition;
use App\Entity\Product;
use App\Entity\ProductValue;
use App\Entity\ProductVariant;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $attrs = [
            ['code' => 'description', 'label' => 'Description', 'type' => 'text', 'localizable' => true, 'scopable' => true],
            ['code' => 'brand', 'label' => 'Brand', 'type' => 'text', 'localizable' => false, 'scopable' => false],
            ['code' => 'color', 'label' => 'Color', 'type' => 'select', 'localizable' => false, 'scopable' => false],
            ['code' => 'material', 'label' => 'Material', 'type' => 'text', 'localizable' => true, 'scopable' => false],
            ['code' => 'care_instructions', 'label' => 'Care instructions', 'type' => 'text', 'localizable' => true, 'scopable' => true],
        ];

        $attributeMap = [];
        foreach ($attrs as $row) {
            $attribute = (new AttributeDefinition())
                ->setCode($row['code'])
                ->setLabel($row['label'])
                ->setType($row['type'])
                ->setLocalizable($row['localizable'])
                ->setScopable($row['scopable']);
            $manager->persist($attribute);
            $attributeMap[$row['code']] = $attribute;
        }

        $sneakers = (new Product())
            ->setSku('SNK-001')
            ->setName('Trail Runner Pro')
            ->setFamily('shoes')
            ->setStatus('enrichment');
        $sneakers->addValue((new ProductValue())->setAttribute($attributeMap['brand'])->setData('NorthPeak'));
        $sneakers->addValue((new ProductValue())->setAttribute($attributeMap['description'])->setData('Lightweight trail sneaker.')->setLocale('en_US')->setScope('ecommerce'));
        $sneakers->addValue((new ProductValue())->setAttribute($attributeMap['description'])->setData('Baskets trail légères.')->setLocale('fr_FR')->setScope('ecommerce'));
        $sneakers->addVariant((new ProductVariant())->setSku('SNK-001-RED-42')->setAxes(['color' => 'red', 'size' => '42']));
        $sneakers->addVariant((new ProductVariant())->setSku('SNK-001-BLU-43')->setAxes(['color' => 'blue', 'size' => '43']));
        $manager->persist($sneakers);

        $jacket = (new Product())
            ->setSku('JKT-014')
            ->setName('Alpine Softshell')
            ->setFamily('apparel')
            ->setStatus('draft');
        $jacket->addValue((new ProductValue())->setAttribute($attributeMap['brand'])->setData('AlpineCo'));
        $jacket->addValue((new ProductValue())->setAttribute($attributeMap['material'])->setData('Recycled polyester')->setLocale('en_US'));
        $jacket->addVariant((new ProductVariant())->setSku('JKT-014-GRN-M')->setAxes(['color' => 'green', 'size' => 'M']));
        $manager->persist($jacket);

        $bottle = (new Product())
            ->setSku('BTL-200')
            ->setName('Thermo Flask 500ml')
            ->setFamily('accessories')
            ->setStatus('ready');
        $bottle->addValue((new ProductValue())->setAttribute($attributeMap['brand'])->setData('HydroKit'));
        $bottle->addValue((new ProductValue())->setAttribute($attributeMap['care_instructions'])->setData('Hand wash only')->setLocale('en_US')->setScope('ecommerce'));
        $manager->persist($bottle);

        $manager->flush();
    }
}
