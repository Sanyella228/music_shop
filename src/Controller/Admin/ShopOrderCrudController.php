<?php

namespace App\Controller\Admin;

use App\Entity\ShopOrder;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField; 
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;

class ShopOrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ShopOrder::class;
    }

    
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL); 
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            
            IdField::new('id', 'ID')->hideOnForm(),

            
            AssociationField::new('user', 'Client'),

            
            DateTimeField::new('createdAt', 'Date Created')
                ->setFormat('short', 'short')
                ->setDisabled(), 

            
            ChoiceField::new('status', 'Status')->setChoices([
                'New' => 'NEW',
                'Paid' => 'PAID',
                'Shipped' => 'SHIPPED',
                'Cancelled' => 'CANCELLED',
            ]),

            
            MoneyField::new('totalPrice', 'Total')->setCurrency('PLN')->setStoredAsCents(false)->setDisabled(),
        ];
    }
}