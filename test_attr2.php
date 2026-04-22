<?php
#[Attribute]
class Layout { public function __construct($a){} }
class Component {}

#[Layout('guest')]
new class extends Component {};
echo 'Valid';
