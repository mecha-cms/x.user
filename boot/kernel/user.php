<?php

class User extends Page {

    public function __toString(): string {
        if (is_string($s = $this->title())) {
            return $s;
        }
        return (string) $this->user();
    }

    public function route(...$lot) {
        if (0 !== strpos($this->path ?? P, LOT . D . 'user' . D)) {
            return parent::route(...$lot);
        }
        if (!is_string($name = $this->name())) {
            return null;
        }
        return strtr(rawurlencode('/' . trim(state('x.user.hub') ?? 'user', '/') . '/' . $name), ['%2F' => '/']);
    }

    public function user() {
        return $this->file->exist() ? '@' . $this->name() : null;
    }

}