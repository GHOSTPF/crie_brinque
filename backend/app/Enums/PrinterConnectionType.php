<?php

namespace App\Enums;

/**
 * Como o sistema conversa com a impressora.
 */
enum PrinterConnectionType: string
{
    /** Sem integração: tudo é cadastrado à mão. */
    case Manual = 'manual';

    /** Bambu Lab: MQTT sobre TLS (porta 8883), usuário bblp + access code. */
    case BambuLan = 'bambu_lan';

    /** Flashforge (AD5X, 5M...): HTTP na porta 8898 com serial + check code. */
    case FlashforgeHttp = 'flashforge_http';

    /** Klipper/Moonraker (Snapmaker U1 e outras): HTTP REST. */
    case Moonraker = 'moonraker';

    /** Impressora falsa para testar as telas (desligada em produção). */
    case Simulator = 'simulator';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Sem conexão (manual)',
            self::BambuLan => 'Bambu Lab (LAN / MQTT)',
            self::FlashforgeHttp => 'Flashforge (HTTP)',
            self::Moonraker => 'Klipper / Moonraker (Snapmaker U1)',
            self::Simulator => 'Simulador (teste)',
        };
    }

    public function defaultPort(): ?int
    {
        return match ($this) {
            self::BambuLan => 8883,
            self::FlashforgeHttp => 8898,
            self::Moonraker => 80,
            default => null,
        };
    }

    public function requiresHost(): bool
    {
        return in_array($this, [self::BambuLan, self::FlashforgeHttp, self::Moonraker], true);
    }

    public function requiresSerial(): bool
    {
        return in_array($this, [self::BambuLan, self::FlashforgeHttp], true);
    }

    /** Access code (Bambu) ou check code (Flashforge). No Moonraker é a API key opcional. */
    public function requiresAccessCode(): bool
    {
        return in_array($this, [self::BambuLan, self::FlashforgeHttp], true);
    }

    public function connected(): bool
    {
        return $this !== self::Manual;
    }

    /**
     * Onde encontrar os dados na impressora.
     */
    public function help(): ?string
    {
        return match ($this) {
            self::BambuLan => 'Na tela: Configurações > WLAN (IP e access code) e Configurações > Dispositivo (serial). Ative LAN Only + Developer Mode — enquanto ligado, a nuvem e o Bambu Handy podem não funcionar.',
            self::FlashforgeHttp => 'Na tela: Configurações > Rede, ative o modo "LAN Only". O serial fica em Configurações > Sobre e o check code aparece ao ativar o modo LAN.',
            self::Moonraker => 'Só o IP da impressora. No firmware de fábrica do U1 não precisa de API key na mesma rede. Porta 80 (ou 7125 em Klipper comum).',
            self::Simulator => 'Gera dados falsos para testar as telas. Não precisa de IP.',
            self::Manual => null,
        };
    }

    /**
     * @return list<self>
     */
    public static function available(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $type) => $type !== self::Simulator || config('printers.simulator'),
        ));
    }

    /**
     * @return list<string>
     */
    public static function availableValues(): array
    {
        return array_map(fn (self $type) => $type->value, self::available());
    }
}
