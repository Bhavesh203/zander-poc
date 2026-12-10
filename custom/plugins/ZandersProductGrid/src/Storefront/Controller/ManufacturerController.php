<?php

declare(strict_types=1);

namespace ZandersProductGrid\Storefront\Controller;

use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['storefront']])]
class ManufacturerController extends StorefrontController
{
    public function __construct(
        private readonly EntityRepository $manufacturerRepository,
    ) {
    }

    #[Route(path: '/brands', name: 'frontend.zanders.brands', methods: ['GET'])]
    #[Route(path: '/manufacturers', name: 'frontend.zanders.manufacturers', methods: ['GET'])]
    public function index(SalesChannelContext $context): Response
    {
        $criteria = new Criteria();
        $criteria->addAssociation('media');
        $criteria->addSorting(new FieldSorting('name', FieldSorting::ASCENDING));

        $manufacturers = $this->manufacturerRepository->search($criteria, $context->getContext());

        return $this->renderStorefront('@ZandersDesignTheme/storefront/page/brands/index.html.twig', [
            'manufacturers' => $manufacturers,
        ]);
    }
}
