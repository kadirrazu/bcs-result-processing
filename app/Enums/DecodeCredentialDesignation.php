<?php

namespace App\Enums;

enum DecodeCredentialDesignation: string
{
    case Chairman = 'Chairman';
    case Member = 'Member';
    case SystemManager = 'System Manager';
    case SeniorSystemAnalyst = 'Senior System Analyst';
    case SystemAnalyst = 'System Analyst';
    case SeniorProgrammer = 'Senior Programmer';
    case Programmer = 'Programmer';
    case ExamController = 'Exam Controller';
}
