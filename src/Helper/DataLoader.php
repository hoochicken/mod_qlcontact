<?php
/**
 * mod_qlcontact
 *
 * @copyright  Copyright (C) 2026. All rights reserved.
 * @license    GNU General Public License version 2 or later;
 */

namespace Hoochicken\Module\Qlcontact\Site\Helper;

/**
 * Loads the contact / category / subcategories to display, depending on the configured display type.
 */
class DataLoader
{
    private Database $database;

    public function __construct(Database $database)
    {
        $this->database = $database;
    }

    /**
     * @return array{contact: ?Contact, category: ?Category, subcategories: Category[]}
     */
    public function load(ParametersCustom $parameters): array
    {
        return [
            'contact' => $parameters->isDisplayTypeContact() ? $this->loadContact($parameters) : null,
            'category' => $parameters->isDisplayTypeCategory() ? $this->loadCategory($parameters) : null,
            'subcategories' => $parameters->isDisplayTypeSubcategories() ? $this->loadSubcategories($parameters) : [],
        ];
    }

    private function loadContact(ParametersCustom $parameters): ?Contact
    {
        return $this->database->getContactById($parameters->getContact());
    }

    private function loadCategory(ParametersCustom $parameters): ?Category
    {
        $category = $this->database->getCategoryById($parameters->getCategory());
        if (null === $category) {
            return null;
        }
        $category->setContacts($this->database->getContactsByCategoryId([$category->getId()]));
        return $category;
    }

    /**
     * @return Category[]
     */
    private function loadSubcategories(ParametersCustom $parameters): array
    {
        $categories = $this->database->getSubcategories($parameters->getParentCategory());
        if (empty($categories)) {
            return [];
        }
        $categoryIds = array_map(static fn(Category $category) => $category->getId(), $categories);
        $contacts = $this->database->getContactsByCategoryId($categoryIds);
        return $this->database->mapContactsToCategories($categories, $contacts);
    }
}
