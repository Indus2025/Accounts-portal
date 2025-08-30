import { ComponentFixture, TestBed } from '@angular/core/testing';

import { WhatsmissingComponent } from './whatsmissing.component';

describe('WhatsmissingComponent', () => {
  let component: WhatsmissingComponent;
  let fixture: ComponentFixture<WhatsmissingComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ WhatsmissingComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(WhatsmissingComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
