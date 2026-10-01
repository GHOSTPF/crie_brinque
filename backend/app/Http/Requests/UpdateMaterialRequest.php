<?php

namespace App\Http\Requests;

/**
 * Mesmas regras da criação; a regra unique ignora o próprio material
 * (resolvido a partir da rota em StoreMaterialRequest::rules()).
 */
class UpdateMaterialRequest extends StoreMaterialRequest
{
}
