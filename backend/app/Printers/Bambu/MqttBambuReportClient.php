<?php

namespace App\Printers\Bambu;

use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Exceptions\ConnectingToBrokerFailedException;
use PhpMqtt\Client\Exceptions\MqttClientException;
use PhpMqtt\Client\MqttClient;

/**
 * MQTT local da Bambu Lab:
 *
 *   broker   mqtts://IP:8883 (TLS com certificado próprio da Bambu)
 *   usuário  bblp / senha = access code
 *   assina   device/{serial}/report
 *   publica  device/{serial}/request  {"pushing":{"sequence_id":"0","command":"pushall"}}
 *
 * Conecta, pede o relatório completo, espera a primeira resposta com
 * "gcode_state" e desconecta. Desde 2025 o controle via LAN exige o
 * "LAN Only + Developer Mode" ligado na impressora.
 *
 * O certificado da impressora é autoassinado, por isso a verificação TLS
 * fica desligada — aceitável só na rede local (ver config/printers.php).
 */
class MqttBambuReportClient implements BambuReportClient
{
    public function fetchReport(PrinterConnection $connection, int $timeoutSeconds): array
    {
        $serial = (string) $connection->serialNumber;

        $settings = (new ConnectionSettings)
            ->setUsername('bblp')
            ->setPassword($connection->accessCode)
            ->setUseTls(true)
            ->setTlsVerifyPeer(false)
            ->setTlsVerifyPeerName(false)
            ->setTlsSelfSignedAllowed(true)
            ->setConnectTimeout(min(5, $timeoutSeconds))
            ->setSocketTimeout($timeoutSeconds)
            ->setKeepAliveInterval(30);

        $client = new MqttClient((string) $connection->host, (int) $connection->port(), 'printcost3d-'.bin2hex(random_bytes(4)), MqttClient::MQTT_3_1_1);

        $report = null;

        try {
            $client->connect($settings, true);

            $client->subscribe("device/{$serial}/report", function (string $topic, string $message) use (&$report, $client) {
                $data = json_decode($message, true);

                if (is_array($data) && isset($data['print']['gcode_state'])) {
                    $report = $data['print'];
                    $client->interrupt();
                }
            });

            $client->registerLoopEventHandler(function (MqttClient $client, float $elapsed) use ($timeoutSeconds) {
                if ($elapsed >= $timeoutSeconds) {
                    $client->interrupt();
                }
            });

            $client->publish("device/{$serial}/request", (string) json_encode([
                'pushing' => ['sequence_id' => '0', 'command' => 'pushall'],
            ]));

            $client->loop(true);
            $client->disconnect();
        } catch (ConnectingToBrokerFailedException $e) {
            // Código 5 do MQTT = não autorizado (access code errado).
            if (str_contains(strtolower($e->getMessage()), 'not authorized') || $e->getConnectionErrorCode() === '5') {
                throw PrinterConnectionException::unauthorized('o access code e se o modo LAN Only + Developer Mode está ligado');
            }

            throw PrinterConnectionException::unreachable((string) $connection->host, $connection->port(), 'MQTT/TLS');
        } catch (MqttClientException $e) {
            throw PrinterConnectionException::unreachable((string) $connection->host, $connection->port(), $e->getMessage());
        }

        if ($report === null) {
            throw new PrinterConnectionException('A impressora conectou mas não enviou o relatório em '.$timeoutSeconds.' s. Confira o número de série.');
        }

        return $report;
    }
}
