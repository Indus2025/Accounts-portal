import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AdditionalexpenseComponent } from './additionalexpense.component';

describe('AdditionalexpenseComponent', () => {
  let component: AdditionalexpenseComponent;
  let fixture: ComponentFixture<AdditionalexpenseComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AdditionalexpenseComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AdditionalexpenseComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
