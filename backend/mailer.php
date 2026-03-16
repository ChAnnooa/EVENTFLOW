<?php
// backend/mailer.php
// A simple SMTP client to send emails via Gmail

class Mailer {
    private $host = "smtp.gmail.com";
    private $port = 587;
    private $user = "arbutantecristian6@gmail.com";
    private $pass = "nudk xyur fzzo qoag";
    private $debugFile = __DIR__ . "/mailer_debug.log";

    private function log($msg) {
        file_put_contents($this->debugFile, "[" . date("Y-m-d H:i:s") . "] " . $msg . "\n", FILE_APPEND);
    }

    public function send($to, $subject, $message, $fromEmail, $fromName) {
        $this->log("--- New Send Request ---");
        $this->log("To: $to, Subject: $subject");
        
        $headers = [
            "MIME-Version" => "1.0",
            "Content-type" => "text/plain; charset=utf-8",
            "From" => "$fromName <$fromEmail>",
            "To" => $to,
            "Subject" => $subject,
            "Date" => date("r"),
            "Message-ID" => "<" . uniqid() . "@" . $this->host . ">"
        ];

        $headerStr = "";
        foreach ($headers as $k => $v) {
            $headerStr .= "$k: $v\r\n";
        }

        try {
            $this->log("Connecting to {$this->host}:{$this->port}");
            $socket = fsockopen($this->host, $this->port, $errno, $errstr, 15);
            if (!$socket) throw new Exception("Connection failed: $errstr ($errno)");

            $this->log("S: " . $this->getResponse($socket));

            $this->sendCommand($socket, "EHLO eventflow.com");
            $this->sendCommand($socket, "STARTTLS");

            $this->log("Starting TLS encryption...");
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("TLS encryption failed");
            }

            $this->sendCommand($socket, "EHLO eventflow.com");
            $this->sendCommand($socket, "AUTH LOGIN");
            $this->sendCommand($socket, base64_encode($this->user), true);
            $this->sendCommand($socket, base64_encode($this->pass), true);
            $this->sendCommand($socket, "MAIL FROM: <{$this->user}>");
            $this->sendCommand($socket, "RCPT TO: <$to>");
            $this->sendCommand($socket, "DATA");
            $this->sendCommand($socket, $headerStr . "\r\n" . $message . "\r\n.");
            $this->sendCommand($socket, "QUIT");

            fclose($socket);
            $this->log("--- Successfully Sent ---");
            return true;
        } catch (Exception $e) {
            $this->log("--- FAILED: " . $e->getMessage() . " ---");
            return false;
        }
    }

    private function sendCommand($socket, $cmd, $isSensitive = false) {
        $this->log("C: " . ($isSensitive ? "[Sensitive Content]" : (strlen($cmd) > 100 ? "[Long Data]" : $cmd)));
        fwrite($socket, $cmd . "\r\n");
        $resp = $this->getResponse($socket);
        $this->log("S: " . $resp);
        // Check for common SMTP error codes (4xx and 5xx)
        if (preg_match('/^[45]/', $resp)) {
            throw new Exception("SMTP Error: " . $resp);
        }
        return $resp;
    }

    private function getResponse($socket) {
        $response = "";
        while ($str = fgets($socket, 515)) {
            $response .= $str;
            if (substr($str, 3, 1) == " ") break;
        }
        return trim($response);
    }
}
?>
