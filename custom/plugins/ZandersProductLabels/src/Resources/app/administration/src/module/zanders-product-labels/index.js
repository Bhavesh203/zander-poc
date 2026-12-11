import './page/zanders-product-label-list';
import './page/zanders-product-label-detail';

Shopware.Module.register('zanders-product-labels', {
    type: 'plugin',
    name: 'zanders-product-labels',
    title: 'Product Labels',
    description: 'Manage custom product labels',
    color: '#991020',
    icon: 'regular-tag',

    routes: {
        list: {
            component: 'zanders-product-label-list',
            path: 'list',
        },
        create: {
            component: 'zanders-product-label-detail',
            path: 'create',
            meta: { parentPath: 'zanders.product.labels.list' },
        },
        detail: {
            component: 'zanders-product-label-detail',
            path: 'detail/:id',
            meta: { parentPath: 'zanders.product.labels.list' },
        },
    },

    navigation: [{
        id: 'zanders-product-labels',
        label: 'Product Labels',
        color: '#991020',
        path: 'zanders.product.labels.list',
        icon: 'regular-tag',
        parent: 'sw-catalogue',
        position: 100,
    }],
});

