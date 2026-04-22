<?php
#[Attribute]
class Layout { public function __construct($n) {} }
class Component {}

#[Layout('layouts.guest')]
new class extends Component {};

echo "done\n";
