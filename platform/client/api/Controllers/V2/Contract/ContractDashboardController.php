<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers\V2\Contract;

use PDO;
use Exception;
use Isokoni\Api\Core\Response;
use Isokoni\Api\Core\Validator;
use Isokoni\Api\Models\ContractCustomer;
use Isokoni\Api\Models\ContractProduct;
use Isokoni\Api\Models\ContractMessage;

/**
 * --------------------------------------------------------------------------
 * ContractDashboardController
 * --------------------------------------------------------------------------
 *
 * Customer-facing contract browsing. All routes require authentication.
 * Customers can only see contracts assigned to their user_id.
 *
 * Routes:
 *   GET /api/v2/contract/dashboard           → index()    summary stats
 *   GET /api/v2/contract/my-contracts        → list()     paginated list
 *   GET /api/v2/contract/{id}                → show()     single contract
 *   GET /api/v2/contract/{id}/products       → products() contract products
 *   GET /api/v2/contract/{id}/messages       → messages() admin messages
 *
 * Related Models:
 *   ContractCustomer.php, ContractProduct.php, ContractMessage.php
 *
 * Related Tables:
 *   isk_contract_customers, isk_contract_products,
 *   isk_contract_orders, isk_contract_messages
 *
 */
class ContractDashboardController
{
    private PDO $pdo;
    private ContractCustomer $contract;
    private ContractProduct $product;
    private ContractMessage $message;

    public function __construct(PDO $pdo)
    {
        $this->pdo      = $pdo;
        $this->contract = new ContractCustomer($pdo);
        $this->product  = new ContractProduct($pdo);
        $this->message  = new ContractMessage($pdo);
    }

    // ==========================================================
    // DASHBOARD SUMMARY
    // GET /contract/dashboard  [auth]
    // ==========================================================

    public function index(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);

            $summary = $this->contract->getDashboardSummary($userId);

            // -------------------
            // Recent active contracts (up to 3)
            // -------------------

            $recentResult = $this->contract->getByUser($userId, [
                'status'   => 'active',
                'page'     => 1,
                'per_page' => 3,
            ]);

            return Response::success('Contract dashboard loaded.', [
                'summary'          => $summary,
                'recent_contracts' => $recentResult['data'],
            ]);

        } catch (Exception $e) {
            return Response::serverError('Failed to load contract dashboard.');
        }
    }

    // ==========================================================
    // LIST CONTRACTS
    // GET /contract/my-contracts  [auth]
    // ==========================================================

    public function list(array $request): string
    {
        try {

            $userId = (int) ($request['auth']['id'] ?? 0);
            $query  = $request['query'] ?? [];

            $validation = Validator::validate($query, [
                'status'   => 'nullable|in:active,expired,pending',
                'page'     => 'nullable|integer',
                'per_page' => 'nullable|integer',
            ]);

            if (!$validation['valid']) {
                return Response::validationError('Invalid query parameters.', array_keys($validation['errors']));
            }

            $result = $this->contract->getByUser($userId, [
                'status'   => $query['status']   ?? null,
                'page'     => $query['page']      ?? 1,
                'per_page' => $query['per_page']  ?? 10,
            ]);

            return Response::paginated($result, 'Contracts fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch contracts.');
        }
    }

    // ==========================================================
    // SINGLE CONTRACT DETAIL
    // GET /contract/{id}  [auth]
    // ==========================================================

    public function show(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            $contract = $this->contract->findByIdAndUser($contractId, $userId);

            if (!$contract) {
                return Response::notFound('Contract not found.');
            }

            return Response::success('Contract fetched successfully.', $contract);

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch contract.');
        }
    }

    // ==========================================================
    // CONTRACT PRODUCTS
    // GET /contract/{id}/products  [auth]
    // ==========================================================

    /**
     * Returns the list of products and their custom prices for a contract.
     * Products with expired per-item dates are included but flagged as unavailable.
     *
     * Query params:
     *   available_only=1  → only return products with valid dates
     *   search=           → product name search
     *   page, per_page
     */
    public function products(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);
            $query      = $request['query'] ?? [];

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            // -------------------
            // Verify contract ownership
            // -------------------

            $contract = $this->contract->findByIdAndUser($contractId, $userId);

            if (!$contract) {
                return Response::notFound('Contract not found.');
            }

            $result = $this->product->getByContract($contractId, [
                'available_only' => !empty($query['available_only']),
                'search'         => $query['search']   ?? null,
                'page'           => $query['page']     ?? 1,
                'per_page'       => $query['per_page'] ?? 20,
            ]);

            return Response::paginated($result, 'Contract products fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch contract products.');
        }
    }

    // ==========================================================
    // CONTRACT MESSAGES
    // GET /contract/{id}/messages  [auth]
    // ==========================================================

    public function messages(array $request): string
    {
        try {

            $userId     = (int) ($request['auth']['id'] ?? 0);
            $contractId = (int) ($request['params']['id'] ?? 0);
            $query      = $request['query'] ?? [];

            if ($contractId <= 0) {
                return Response::badRequest('Invalid contract ID.');
            }

            // -------------------
            // Verify contract ownership
            // -------------------

            $contract = $this->contract->findByIdAndUser($contractId, $userId);

            if (!$contract) {
                return Response::notFound('Contract not found.');
            }

            $page    = max(1, (int) ($query['page'] ?? 1));
            $perPage = min(50, max(1, (int) ($query['per_page'] ?? 20)));

            $result = $this->message->getByContract($contractId, $page, $perPage);

            return Response::paginated($result, 'Messages fetched successfully.');

        } catch (Exception $e) {
            return Response::serverError('Failed to fetch messages.');
        }
    }
}
