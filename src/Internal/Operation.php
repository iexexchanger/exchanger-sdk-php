<?php

declare(strict_types=1);

namespace IEXExchanger\Sdk\Internal;

/**
 * Describes the REST operations available to the request pipeline.
 *
 * Resource methods supply parameters and decoders. The selected case decides
 * how the request is encoded and whether credentials or a write key are required.
 *
 * @internal
 * @generated From the reviewed Public API contract.
 */
enum Operation: string
{
    case SystemCheck = 'getPing';
    case SystemAuthenticate = 'getPrivatePing';
    case SystemHealth = 'getPrivateHealthClient';
    case SystemScopes = 'getPrivateScopes';
    case SystemUsage = 'getPrivateUsage';
    case RegistryPublicContracts = 'getPublicContracts';
    case RegistryPublicContract = 'getPublicContractsByContract';
    case RegistryPublicSchemas = 'getPublicSchemas';
    case RegistryPublicSchema = 'getPublicSchemasBySchema';
    case RegistryContracts = 'getPrivateContracts';
    case RegistryContract = 'getPrivateContractsByContract';
    case RegistrySchemas = 'getPrivateSchemas';
    case RegistrySchema = 'getPrivateSchemasBySchema';
    case CatalogPaymentSystems = 'getPrivateExchangePaymentSystems';
    case CatalogRoutes = 'getPrivateExchangeRoutes';
    case CatalogRoute = 'getPrivateExchangeRoutesByRoute';
    case CatalogResolve = 'getPrivateExchangeRoutesDetails';
    case CatalogDetails = 'getPrivateExchangeRoutesByRouteDetails';
    case CatalogCapabilities = 'getPrivateExchangeRoutesByRouteCapabilities';
    case CatalogPairDetails = 'getPrivateExchangeRoutesByFromByToDetails';
    case CatalogPairCapabilities = 'getPrivateExchangeRoutesByFromByToCapabilities';
    case ExchangeQuote = 'postPrivateExchangeQuotes';
    case ExchangeSimulate = 'postPrivateSandboxExchangeOrdersSimulate';
    case ExchangePreflight = 'postPrivateExchangeOrdersPreflight';
    case ExchangeSubmit = 'postPrivateExchangeOrders';
    case OrdersFind = 'getPrivateExchangeOrdersByOrder';
    case OrdersCancelByDelete = 'deletePrivateExchangeOrdersByOrder';
    case OrdersStatus = 'getPrivateExchangeOrdersByOrderStatus';
    case OrdersActions = 'getPrivateExchangeOrdersByOrderActions';
    case OrdersConfirm = 'postPrivateExchangeOrdersByOrderConfirm';
    case OrdersCancel = 'postPrivateExchangeOrdersByOrderCancel';
    case OrdersSummary = 'getPrivateExchangeOrdersByOrderStatusSummary';
    case HistoryPublicStatuses = 'getPublicOrdersStatuses';
    case HistoryStatuses = 'getPrivateOrdersStatuses';
    case HistoryList = 'getPrivateOrders';
    case HistoryGet = 'getPrivateOrdersByOrder';
    case PaymentsInstructions = 'getPrivateExchangeOrdersByOrderPaymentInstructions';
    case PaymentsPrepare = 'postPrivateExchangeOrdersByOrderPaymentInstructions';
    case PaymentsStatus = 'getPrivateExchangeOrdersByOrderPaymentStatus';
    case PaymentsReceipts = 'getPrivateExchangeOrdersByOrderReceipts';
    case PaymentsAttachReceipt = 'postPrivateExchangeOrdersByOrderReceipts';
    case VerificationForOrder = 'getPrivateExchangeOrdersByOrderVerifications';
    case VerificationSubmit = 'postPrivateExchangeOrdersByOrderVerificationsSubmit';
    case VerificationRequirements = 'getPrivateVerificationsRequirements';
    case VerificationIdentityForm = 'getPrivateVerificationsIdentity';
    case VerificationSubmitIdentity = 'postPrivateVerificationsIdentity';
    case VerificationIdentity = 'getPrivateVerificationsIdentityByVerification';
    case VerificationIdentityActions = 'getPrivateVerificationsIdentityByVerificationActions';
    case VerificationSubmitCard = 'postPrivateVerificationsCards';
    case VerificationCard = 'getPrivateVerificationsCardsByVerification';
    case VerificationCardActions = 'getPrivateVerificationsCardsByVerificationActions';
    case FilesBegin = 'postPrivateFilesUploadIntents';
    case FilesStatus = 'getPrivateFilesUploadIntentsByIntent';
    case FilesCommit = 'postPrivateFilesUploadIntentsByIntentCommit';
    case FilesAttachField = 'postPrivateExchangeRouteFieldFiles';
    case AccountProfile = 'getPrivateClient';
    case AccountReviews = 'getPrivateReviews';
    case AccountReview = 'postPrivateReviews';
    case PartnersProfile = 'getPrivatePartner';
    case PartnersStatistics = 'getPrivatePartnerStatistics';
    case PartnersReferrals = 'getPrivatePartnerReferrals';
    case PartnersExchanges = 'getPrivatePartnerExchanges';
    case PayoutsMethods = 'getPrivatePartnerPayoutMethods';
    case PayoutsList = 'getPrivatePartnerPayouts';
    case PayoutsGet = 'getPrivatePartnerPayoutsByPayout';
    case PayoutsRequest = 'postPrivatePartnerPayouts';
    case PayoutsPreview = 'postPrivatePartnerPayoutsPreview';
    case SubscriptionsList = 'getPrivateWebhooks';
    case SubscriptionsSubscribe = 'postPrivateWebhooks';
    case SubscriptionsTest = 'postPrivateWebhooksTest';
    case SubscriptionsGet = 'getPrivateWebhooksByWebhook';
    case SubscriptionsUpdate = 'patchPrivateWebhooksByWebhook';
    case SubscriptionsUnsubscribe = 'deletePrivateWebhooksByWebhook';
    case SubscriptionsRotateSecret = 'postPrivateWebhooksByWebhookRotateSecret';
    case NotificationsEvents = 'getPrivateWebhooksEvents';
    case NotificationsEvent = 'getPrivateWebhooksEventsByEvent';
    case NotificationsDeliveries = 'getPrivateWebhooksDeliveries';
    case NotificationsDelivery = 'getPrivateWebhooksDeliveriesByDelivery';
    case NotificationsRetry = 'postPrivateWebhooksDeliveriesByDeliveryRetry';

    /**
     * Selects the HTTP verb used both for the signature and for transport.
     *
     * @return string
     */
    public function method(): string
    {
        return match ($this) {
            self::ExchangeQuote,
            self::ExchangeSimulate,
            self::ExchangePreflight,
            self::ExchangeSubmit,
            self::OrdersConfirm,
            self::OrdersCancel,
            self::PaymentsPrepare,
            self::PaymentsAttachReceipt,
            self::VerificationSubmit,
            self::VerificationSubmitIdentity,
            self::VerificationSubmitCard,
            self::FilesBegin,
            self::FilesCommit,
            self::FilesAttachField,
            self::AccountReview,
            self::PayoutsRequest,
            self::PayoutsPreview,
            self::SubscriptionsSubscribe,
            self::SubscriptionsTest,
            self::SubscriptionsRotateSecret,
            self::NotificationsRetry => 'POST',
            self::OrdersCancelByDelete,
            self::SubscriptionsUnsubscribe => 'DELETE',
            self::SubscriptionsUpdate => 'PATCH',
            default => 'GET',
        };
    }

    /**
     * Returns the relative path before binding and escaping individual segments.
     *
     * @return string
     */
    public function path(): string
    {
        return match ($this) {
            self::SystemCheck => '/ping',
            self::SystemAuthenticate => '/private/ping',
            self::SystemHealth => '/private/health/client',
            self::SystemScopes => '/private/scopes',
            self::SystemUsage => '/private/usage',
            self::RegistryPublicContracts => '/public/contracts',
            self::RegistryPublicContract => '/public/contracts/{contract}',
            self::RegistryPublicSchemas => '/public/schemas',
            self::RegistryPublicSchema => '/public/schemas/{schema}',
            self::RegistryContracts => '/private/contracts',
            self::RegistryContract => '/private/contracts/{contract}',
            self::RegistrySchemas => '/private/schemas',
            self::RegistrySchema => '/private/schemas/{schema}',
            self::CatalogPaymentSystems => '/private/exchange/payment-systems',
            self::CatalogRoutes => '/private/exchange/routes',
            self::CatalogRoute => '/private/exchange/routes/{route}',
            self::CatalogResolve => '/private/exchange/routes/details',
            self::CatalogDetails => '/private/exchange/routes/{route}/details',
            self::CatalogCapabilities => '/private/exchange/routes/{route}/capabilities',
            self::CatalogPairDetails => '/private/exchange/routes/{from}/{to}/details',
            self::CatalogPairCapabilities => '/private/exchange/routes/{from}/{to}/capabilities',
            self::ExchangeQuote => '/private/exchange/quotes',
            self::ExchangeSimulate => '/private/sandbox/exchange/orders/simulate',
            self::ExchangePreflight => '/private/exchange/orders/preflight',
            self::ExchangeSubmit => '/private/exchange/orders',
            self::OrdersFind,
            self::OrdersCancelByDelete => '/private/exchange/orders/{order}',
            self::OrdersStatus => '/private/exchange/orders/{order}/status',
            self::OrdersActions => '/private/exchange/orders/{order}/actions',
            self::OrdersConfirm => '/private/exchange/orders/{order}/confirm',
            self::OrdersCancel => '/private/exchange/orders/{order}/cancel',
            self::OrdersSummary => '/private/exchange/orders/{order}/status-summary',
            self::HistoryPublicStatuses => '/public/orders/statuses',
            self::HistoryStatuses => '/private/orders/statuses',
            self::HistoryList => '/private/orders',
            self::HistoryGet => '/private/orders/{order}',
            self::PaymentsInstructions,
            self::PaymentsPrepare => '/private/exchange/orders/{order}/payment-instructions',
            self::PaymentsStatus => '/private/exchange/orders/{order}/payment-status',
            self::PaymentsReceipts,
            self::PaymentsAttachReceipt => '/private/exchange/orders/{order}/receipts',
            self::VerificationForOrder => '/private/exchange/orders/{order}/verifications',
            self::VerificationSubmit => '/private/exchange/orders/{order}/verifications/submit',
            self::VerificationRequirements => '/private/verifications/requirements',
            self::VerificationIdentityForm,
            self::VerificationSubmitIdentity => '/private/verifications/identity',
            self::VerificationIdentity => '/private/verifications/identity/{verification}',
            self::VerificationIdentityActions => '/private/verifications/identity/{verification}/actions',
            self::VerificationSubmitCard => '/private/verifications/cards',
            self::VerificationCard => '/private/verifications/cards/{verification}',
            self::VerificationCardActions => '/private/verifications/cards/{verification}/actions',
            self::FilesBegin => '/private/files/upload-intents',
            self::FilesStatus => '/private/files/upload-intents/{intent}',
            self::FilesCommit => '/private/files/upload-intents/{intent}/commit',
            self::FilesAttachField => '/private/exchange/routes/{route}/fields/{group}/{field}/files',
            self::AccountProfile => '/private/client',
            self::AccountReviews,
            self::AccountReview => '/private/reviews',
            self::PartnersProfile => '/private/partner',
            self::PartnersStatistics => '/private/partner/statistics',
            self::PartnersReferrals => '/private/partner/referrals',
            self::PartnersExchanges => '/private/partner/exchanges',
            self::PayoutsMethods => '/private/partner/payout-methods',
            self::PayoutsList,
            self::PayoutsRequest => '/private/partner/payouts',
            self::PayoutsGet => '/private/partner/payouts/{payout}',
            self::PayoutsPreview => '/private/partner/payouts/preview',
            self::SubscriptionsList,
            self::SubscriptionsSubscribe => '/private/webhooks',
            self::SubscriptionsTest => '/private/webhooks/test',
            self::SubscriptionsGet,
            self::SubscriptionsUpdate,
            self::SubscriptionsUnsubscribe => '/private/webhooks/{webhook}',
            self::SubscriptionsRotateSecret => '/private/webhooks/{webhook}/rotate-secret',
            self::NotificationsEvents => '/private/webhooks/events',
            self::NotificationsEvent => '/private/webhooks/events/{event}',
            self::NotificationsDeliveries => '/private/webhooks/deliveries',
            self::NotificationsDelivery => '/private/webhooks/deliveries/{delivery}',
            self::NotificationsRetry => '/private/webhooks/deliveries/{delivery}/retry',
        };
    }

    /**
     * Decides whether this operation requires a paired token and signing secret.
     *
     * @return bool
     */
    public function signed(): bool
    {
        return match ($this) {
            self::SystemCheck,
            self::RegistryPublicContracts,
            self::RegistryPublicContract,
            self::RegistryPublicSchemas,
            self::RegistryPublicSchema,
            self::HistoryPublicStatuses => false,
            default => true,
        };
    }

    /**
     * Identifies writes requiring a durable caller-supplied idempotency key.
     *
     * @return bool
     */
    public function keyRequired(): bool
    {
        return match ($this) {
            self::ExchangeSubmit,
            self::PaymentsAttachReceipt,
            self::PayoutsRequest => true,
            default => false,
        };
    }

    /**
     * Chooses the payload encoder before request bytes are signed.
     *
     * @return 'none'|'json'|'multipart'
     */
    public function body(): string
    {
        return match ($this) {
            self::ExchangeQuote,
            self::ExchangeSimulate,
            self::ExchangePreflight,
            self::ExchangeSubmit,
            self::OrdersConfirm,
            self::VerificationSubmit,
            self::VerificationSubmitIdentity,
            self::VerificationSubmitCard,
            self::FilesBegin,
            self::AccountReview,
            self::PayoutsRequest,
            self::PayoutsPreview,
            self::SubscriptionsSubscribe,
            self::SubscriptionsTest,
            self::SubscriptionsUpdate => 'json',
            self::PaymentsAttachReceipt,
            self::FilesCommit,
            self::FilesAttachField => 'multipart',
            default => 'none',
        };
    }
}
