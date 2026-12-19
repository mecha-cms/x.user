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
        return '/' . implode('/', _map([trim(state('x.user.sub') ?? 'user', '/'), $name], fn ($v) => rawurlencode($v)));
    }

    public function user() {
        return $this->file->exist() ? '@' . $this->name() : null;
    }

}