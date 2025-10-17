<?php

namespace App\Service;

use Exception;

/**
 * Lida com a criptografia e descriptografia de dados sensíveis.
 * Utiliza Libsodium para criptografia autenticada (AEAD com AES-256-GCM).
 *
 * Princípios Aplicados:
 * - Single Responsibility Principle (SRP): A única responsabilidade desta classe é
 * criptografar e descriptografar strings. Ela não sabe o que são os dados
 * nem onde são armazenados.
 * - Information Expert (GRASP): Esta classe é a especialista em criptografia,
 * possuindo todo o conhecimento necessário para realizar a tarefa de forma segura.
 */
class EncryptionService
{
    private readonly string $encryptionKey;

    /**
     * O construtor recebe o APP_SECRET do Symfony, que é injetado automaticamente
     * pelo container de injeção de dependência.
     *
     * @param string $appSecret A chave secreta da aplicação, definida em .env.
     */
    public function __construct(string $appSecret)
    {
        // Deriva uma chave de criptografia de tamanho fixo a partir do APP_SECRET.
        // Isso garante que a chave tenha o comprimento exato exigido pelo algoritmo.
        $this->encryptionKey = sodium_crypto_generichash(SODIUM_CRYPTO_AEAD_AES256GCM_KEYBYTES, $appSecret);
    }

    /**
     * Criptografa uma string.
     *
     * @param string $data A string de texto plano a ser criptografada.
     * @return string|null A string criptografada e codificada em Base64, ou null em caso de falha.
     */
    public function encrypt(string $data): ?string
    {
        if (empty($data)) {
            return null;
        }

        try {
            // Gera um "nonce" (number used once) - um número aleatório único para cada mensagem.
            // O nonce é crucial para a segurança do AES-GCM e não precisa ser secreto.
            $nonce = random_bytes(SODIUM_CRYPTO_AEAD_AES256GCM_NPUBBYTES);

            // Criptografa os dados usando a chave e o nonce.
            $ciphertext = sodium_crypto_aead_aes256gcm_encrypt(
                $data,
                '', // Dados adicionais de autenticação (não usados aqui)
                $nonce,
                $this->encryptionKey
            );

            // Concatena o nonce com o texto cifrado e codifica em Base64 para armazenamento seguro.
            // O nonce é prepended para que possamos extraí-lo durante a descriptografia.
            return base64_encode($nonce . $ciphertext);
        } catch (Exception) {
            // Captura qualquer exceção durante a geração do nonce ou criptografia.
            return null;
        }
    }

    /**
     * Descriptografa uma string.
     *
     * @param string|null $encryptedData A string criptografada e codificada em Base64.
     * @return string|null O texto plano original, ou null se a descriptografia falhar (ex: chave errada, dados corrompidos).
     */
    public function decrypt(?string $encryptedData): ?string
    {
        if (empty($encryptedData)) {
            return null;
        }

        try {
            $decoded = base64_decode($encryptedData, true);
            if ($decoded === false) {
                return null; // String Base64 inválida.
            }

            $nonceSize = SODIUM_CRYPTO_AEAD_AES256GCM_NPUBBYTES;
            if (mb_strlen($decoded, '8bit') < $nonceSize) {
                return null; // Dados corrompidos ou inválidos (muito curtos).
            }

            // Extrai o nonce do início da string decodificada.
            $nonce = mb_substr($decoded, 0, $nonceSize, '8bit');
            // O restante é o texto cifrado.
            $ciphertext = mb_substr($decoded, $nonceSize, null, '8bit');

            // Tenta descriptografar usando a chave e o nonce.
            // Se os dados foram adulterados ou a chave está errada, esta função retornará false.
            $decrypted = sodium_crypto_aead_aes256gcm_decrypt(
                $ciphertext,
                '',
                $nonce,
                $this->encryptionKey
            );

            return $decrypted !== false ? $decrypted : null;
        } catch (Exception) {
            // Captura qualquer exceção durante o processo.
            return null;
        }
    }
}
