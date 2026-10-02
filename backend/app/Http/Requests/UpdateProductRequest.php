<?php

namespace App\Http\Requests;

/**
 * Mesmas regras da criação; a regra unique do código ignora o próprio produto
 * (resolvido a partir da rota em StoreProductRequest::rules()).
 */
class UpdateProductRequest extends StoreProductRequest
{
}
